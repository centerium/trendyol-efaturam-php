<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam;

use Centerium\TrendyolEfaturam\Contracts\TokenLock;
use Centerium\TrendyolEfaturam\Contracts\TokenStore;
use Centerium\TrendyolEfaturam\Contracts\Transport;
use Centerium\TrendyolEfaturam\Enums\Status;
use Centerium\TrendyolEfaturam\Exception\ApiRequestFailed;
use Centerium\TrendyolEfaturam\Exception\AuthenticationFailed;
use Centerium\TrendyolEfaturam\Exception\AuthorizationExpired;
use Centerium\TrendyolEfaturam\Exception\IdentityNotResolved;
use Centerium\TrendyolEfaturam\Requests\CancelEArchiveRequest;
use Centerium\TrendyolEfaturam\Requests\CreateInvoiceRequest;
use Centerium\TrendyolEfaturam\Requests\DocumentDownloadRequest;
use Centerium\TrendyolEfaturam\Requests\ReSendRequest;
use Centerium\TrendyolEfaturam\Requests\RequestPayload;
use Centerium\TrendyolEfaturam\Requests\SearchRequest;
use Centerium\TrendyolEfaturam\ValueObjects\AccessToken;
use Centerium\TrendyolEfaturam\ValueObjects\ApplicationStatus;
use Centerium\TrendyolEfaturam\ValueObjects\FileUploadResult;
use Centerium\TrendyolEfaturam\ValueObjects\HttpResponse;
use Centerium\TrendyolEfaturam\ValueObjects\Invoice;
use Centerium\TrendyolEfaturam\ValueObjects\InvoiceStatus;
use Centerium\TrendyolEfaturam\ValueObjects\ReceivedReply;
use Centerium\TrendyolEfaturam\ValueObjects\RemainingCredit;
use Centerium\TrendyolEfaturam\ValueObjects\IdentityClaims;
use Centerium\TrendyolEfaturam\ValueObjects\SearchResponse;
use Centerium\TrendyolEfaturam\ValueObjects\SentReply;
use Centerium\TrendyolEfaturam\ValueObjects\SignInResult;
use Centerium\TrendyolEfaturam\ValueObjects\Taxpayer;
use Psr\Log\LoggerInterface;

/**
 * Trendyol E-Faturam API istemcisi (framework-bagimsiz cekirdek).
 *
 * Token, varsayilan olarak `Authorization: Bearer <token>` header'i ile
 * gonderilir — production gateway'in bekledigi bicim (canli hesapla
 * dogrulandi; signIn token'i `X-Access-Token` YANIT header'inda donerür,
 * OpenAPI dokümaninda yazmaz). Farkli bir hesap tipiyle calisiyorsaniz
 * signIn sonrasi `SignInResult->headers` icindeki ham header'lara bakip
 * setAuthHeader() ile uyarlama yapin.
 *
 * 401 davranisi: token BIR KEZ yenilenir (yeniden signIn) ve istek BIR KEZ
 * tekrarlanir; yine 401 ise AuthorizationExpired firlatilir.
 */
final class TrendyolEfaturamClient
{
    /**
     * signIn yanitinda access token icin sirayla denenir.
     * `X-Access-Token` dogrulanmis header; digerleri farkli hesap tipleri icin fallback.
     */
    public const CANDIDATE_ACCESS_TOKEN_HEADERS = [
        'X-Access-Token',
        'Authorization',
        'Access-Token',
        'Accesstoken',
        'Token',
    ];

    /** signIn yanitinda refresh token icin sirayla denenir. */
    public const CANDIDATE_REFRESH_TOKEN_HEADERS = [
        'X-Refresh-Token',
        'Refresh-Token',
        'Refreshtoken',
    ];

    private string $accessToken = '';

    private string $authHeader = 'Authorization';

    private string $authScheme = 'Bearer';

    /**
     * signIn'in ham yanit header'lari (teshis/uyarlama icin saklanir).
     *
     * @var array<string, string>
     */
    private array $lastSignInHeaders = [];

    /** Token claim'larindan cozulen kimlik (signIn/depodan token yukleyince guncellenir). */
    private ?IdentityClaims $identity = null;

    public function __construct(
        private readonly Config $config,
        private readonly Transport $transport,
        private readonly ?TokenStore $tokenStore = null,
        private readonly ?TokenLock $tokenLock = null,
        private readonly ?LoggerInterface $logger = null,
        string $accessToken = '',
    ) {
        $this->accessToken = $accessToken;
    }

    // ── Token yonetimi ──────────────────────────────────────────────────

    public function setAccessToken(string $token): void
    {
        $this->accessToken = $token;
        $this->identity = null;
    }

    public function accessToken(): string
    {
        return $this->accessToken;
    }

    // ── Kimlik (token claim) yonetimi ───────────────────────────────────

    /**
     * Token'daki kimlik claim'lari (`sub` = userId, `privs` anahtari = companyId).
     *
     * Token henuz yoksa signIn eder; claim okunamazsa bos IdentityClaims doner
     * (firlatmaz — cagiran taraf Config'e donmeyi secebilir).
     */
    public function identity(): IdentityClaims
    {
        if ($this->identity !== null) {
            return $this->identity;
        }
        $this->ensureAccessToken();
        $this->identity = IdentityClaims::fromToken($this->accessToken);

        return $this->identity;
    }

    /**
     * Fatura govdesinde/indirme uclarinda kullanilacak firma ID.
     *
     * Oncelik: Config->companyId → token `privs` (tek firma). Cozulemezse
     * IdentityNotResolved (kullanici cok firmali ya da claim'siz token).
     */
    public function effectiveCompanyId(): int
    {
        if ($this->config->companyId !== null && $this->config->companyId > 0) {
            return $this->config->companyId;
        }
        $claims = $this->identity();
        $only = $claims->onlyCompanyId();
        if ($only === null) {
            throw new IdentityNotResolved(sprintf(
                'trendyol-efaturam: companyId cozulemedi — Config->companyId bos ve token %d firma yetkisi tasıyor'
                . ' (Config->companyId ayarlayin veya tek firmali hesap kullanin).',
                count($claims->companyIds),
            ));
        }

        return (int) $only;
    }

    /**
     * Fatura govdesinde kullanilacak kullanici ID.
     *
     * Oncelik: Config->userId → token `sub`.
     */
    public function effectiveUserId(): int
    {
        if ($this->config->userId !== null && $this->config->userId > 0) {
            return $this->config->userId;
        }
        $userId = $this->identity()->userIdAsInt();
        if ($userId === null) {
            throw new IdentityNotResolved(
                'trendyol-efaturam: userId cozulemedi — Config->userId bos ve token `sub` claim\'i yok.',
            );
        }

        return $userId;
    }

    /**
     * Token'i hangi header ile ve hangi semone on-ekiyle gonderecegini ayarlar.
     *
     * @param string $scheme Bos birakilirsa header ham token'i on-eksiz tasir.
     */
    public function setAuthHeader(string $header, string $scheme = 'Bearer'): void
    {
        $this->authHeader = $header;
        $this->authScheme = $scheme;
    }

    /** @return array<string, string> signIn'in ham yanit header'lari */
    public function lastSignInHeaders(): array
    {
        return $this->lastSignInHeaders;
    }

    /**
     * Bireysel kullanici (e-posta/parola) ile giris yapar.
     *
     * Basarida tespit edilen access token istemciye kaydedilir; TokenStore
     * tanimliysa oraya da yazilir. Kimlik bilgileri verilmezse Config'dekiler
     * kullanilir.
     */
    public function signIn(?string $email = null, ?string $password = null): SignInResult
    {
        $email = $email ?? $this->config->email;
        $password = $password ?? $this->config->password;

        if ($email === '' || $password === '') {
            throw new AuthenticationFailed(
                'trendyol-efaturam: signIn için kimlik bilgisi (e-posta/parola) tanımlı değil.',
                0,
                '',
                '/api/auth/signin',
                'POST',
            );
        }

        // Paralel signIn yarismasini engelle (TokenLock varsa).
        if ($this->tokenLock !== null && $this->config->configId !== null) {
            $key = sprintf('%s:signin:%d', $this->config->lockPrefix, $this->config->configId);
            $result = $this->tokenLock->runExclusive($key, max(5, $this->config->signinLockTtl), function () use ($email, $password): SignInResult {
                return $this->doSignIn($email, $password);
            });
            if ($result instanceof SignInResult) {
                return $result;
            }
            // Kilidi alamadik: baska bir surec signIn'i tamamlamis olabilir → depodan dene.
            $stored = $this->loadStoredToken();
            if ($stored !== null) {
                return new SignInResult(
                    expiresIn: max(0, $stored->expiresAt - time()),
                    accessToken: $stored->accessToken,
                    refreshToken: $stored->refreshToken,
                    claims: IdentityClaims::fromToken($stored->accessToken)->raw,
                );
            }
            throw new AuthorizationExpired(
                'trendyol-efaturam: eşzamanlı signIn sürüyor ve token deposu boş; kısa süre sonra tekrar deneyin.',
                0,
                '',
                '/api/auth/signin',
                'POST',
            );
        }

        return $this->doSignIn($email, $password);
    }

    private function doSignIn(string $email, string $password): SignInResult
    {
        $response = $this->transport->request(
            'POST',
            $this->config->url('/api/auth/signin'),
            $this->headers(authorized: false, accept: 'application/json', jsonBody: true),
            $this->encodeBody(['email' => $email, 'password' => $password]),
        );

        if ($response->status >= 400) {
            $this->logger?->warning('trendyol-efaturam: signIn başarısız', [
                'status' => $response->status,
                'path' => '/api/auth/signin',
            ]);
            throw new AuthenticationFailed(
                sprintf('trendyol-efaturam: POST /api/auth/signin: beklenmeyen durum %d: %s', $response->status, $response->body),
                $response->status,
                $response->body,
                '/api/auth/signin',
                'POST',
                $response->headers,
            );
        }

        // Govde çıplak tamsayidir: token geçerlilik süresi (saniye).
        $expiresIn = 0;
        $trimmed = trim($response->body);
        if ($trimmed !== '' && is_numeric($trimmed)) {
            $expiresIn = (int) $trimmed;
        }

        $accessToken = '';
        foreach (self::CANDIDATE_ACCESS_TOKEN_HEADERS as $header) {
            $value = $response->header($header);
            if ($value !== null && $value !== '') {
                $accessToken = $value;
                break;
            }
        }

        $refreshToken = '';
        foreach (self::CANDIDATE_REFRESH_TOKEN_HEADERS as $header) {
            $value = $response->header($header);
            if ($value !== null && $value !== '') {
                $refreshToken = $value;
                break;
            }
        }

        $this->lastSignInHeaders = $response->headers;

        if ($accessToken !== '') {
            $this->accessToken = self::stripBearerPrefix($accessToken);
            $this->identity = IdentityClaims::fromToken($this->accessToken);
            $this->persistToken($this->accessToken, $refreshToken, $expiresIn);
        } else {
            $this->logger?->error('trendyol-efaturam: signIn token headerleri bulunamadı', [
                'candidates' => self::CANDIDATE_ACCESS_TOKEN_HEADERS,
                'raw_headers' => $response->headers,
            ]);
        }

        return new SignInResult(
            expiresIn: $expiresIn,
            accessToken: self::stripBearerPrefix($accessToken),
            refreshToken: $refreshToken,
            headers: $response->headers,
            claims: $this->identity?->raw ?? [],
        );
    }

    private function persistToken(string $accessToken, string $refreshToken, int $expiresIn): void
    {
        if ($this->tokenStore === null || $this->config->configId === null) {
            return;
        }
        $this->tokenStore->save(
            $this->config->configId,
            new AccessToken(
                accessToken: $accessToken,
                refreshToken: $refreshToken,
                expiresAt: $expiresIn > 0 ? time() + $expiresIn : 0,
            ),
        );
    }

    private function loadStoredToken(): ?AccessToken
    {
        if ($this->tokenStore === null || $this->config->configId === null) {
            return null;
        }
        $token = $this->tokenStore->find($this->config->configId);
        if ($token === null || $token->accessToken === '' || $token->isExpired()) {
            return null;
        }
        return $token;
    }

    /**
     * Yetkili isteklerden once tokeni hazirlar: bellek → depo → signIn.
     */
    private function ensureAccessToken(): void
    {
        if ($this->accessToken !== '') {
            return;
        }
        $stored = $this->loadStoredToken();
        if ($stored !== null) {
            $this->accessToken = $stored->accessToken;
            return;
        }
        if ($this->config->email !== '' && $this->config->password !== '') {
            $this->signIn();
            return;
        }
        throw new AuthenticationFailed(
            'trendyol-efaturam: erişim tokenı yok ve kimlik bilgisi tanımlı değil; önce signIn() çağırın.',
            0,
            '',
            '',
            '',
        );
    }

    /** Token'i gecersiz isaretle (401 sonrasi) — depo + bellek. */
    private function invalidateToken(): void
    {
        $this->accessToken = '';
        $this->identity = null;
        if ($this->tokenStore !== null && $this->config->configId !== null) {
            $this->tokenStore->delete($this->config->configId);
        }
    }

    private static function stripBearerPrefix(string $token): string
    {
        if (strncasecmp($token, 'Bearer ', 7) === 0) {
            return substr($token, 7);
        }
        return $token;
    }

    // ── e-Arşiv ─────────────────────────────────────────────────────────

    /**
     * Yeni e-Arşiv faturası oluşturur (senaryo: EARSIVFATURA).
     * POST /api/invoice/documents/earchive
     */
    public function createEArchive(CreateInvoiceRequest $request): Invoice
    {
        $data = $this->requestJson('POST', '/api/invoice/documents/earchive', $request);
        return Invoice::fromArray(self::asArray($data));
    }

    /**
     * e-Arşiv faturasının güncel durumu.
     * GET /api/invoice/documents/earchive/status/{invoiceUuid}
     */
    public function getEArchiveStatus(string $invoiceUuid): InvoiceStatus
    {
        $path = '/api/invoice/documents/earchive/status/' . rawurlencode($invoiceUuid);
        $data = $this->requestJson('GET', $path);
        return InvoiceStatus::fromArray(self::asArray($data));
    }

    /**
     * Önceden oluşturulmuş e-Arşiv faturasını iptal eder.
     * POST /api/invoice/documents/earchive/cancel
     */
    public function cancelEArchive(CancelEArchiveRequest $request): void
    {
        $this->requestJson('POST', '/api/invoice/documents/earchive/cancel', $request);
    }

    /**
     * Hazır UBL XML dosyasından e-Arşiv faturası oluşturur.
     * POST /api/invoice/documents/earchive-by-file (multipart/form-data)
     *
     * @param string $xml XML içeriği (ham metin)
     * @param array<string, mixed>|null $additionalInformation
     */
    public function createEArchiveByFile(string $filename, string $xml, ?array $additionalInformation = null): FileUploadResult
    {
        $data = $this->requestMultipart('/api/invoice/documents/earchive-by-file', $filename, $xml, $additionalInformation);
        return FileUploadResult::fromArray(self::asArray($data));
    }

    // ── Giden e-Fatura ──────────────────────────────────────────────────

    /**
     * Yeni e-Fatura oluşturur (TEMELFATURA / TICARIFATURA vb. senaryolar).
     * POST /api/invoice/documents/outgoing-einvoice
     */
    public function createOutgoingEInvoice(CreateInvoiceRequest $request): Invoice
    {
        $data = $this->requestJson('POST', '/api/invoice/documents/outgoing-einvoice', $request);
        return Invoice::fromArray(self::asArray($data));
    }

    /**
     * Giden e-Faturanın güncel durumu.
     * GET /api/invoice/documents/outgoing-einvoice/status/{invoiceUuid}
     */
    public function getOutgoingEInvoiceStatus(string $invoiceUuid): InvoiceStatus
    {
        $path = '/api/invoice/documents/outgoing-einvoice/status/' . rawurlencode($invoiceUuid);
        $data = $this->requestJson('GET', $path);
        return InvoiceStatus::fromArray(self::asArray($data));
    }

    /**
     * GİB'in hatalı diye reddettiği e-Faturayı yeniden gönderir.
     * POST /api/invoice/documents/outgoing-einvoice/resend
     */
    public function reSendOutgoingEInvoice(ReSendRequest $request): void
    {
        $this->requestJson('POST', '/api/invoice/documents/outgoing-einvoice/resend', $request);
    }

    /**
     * Hazır UBL XML dosyasından e-Fatura oluşturur.
     * POST /api/invoice/documents/outgoing-einvoice-by-file (multipart/form-data)
     *
     * @param array<string, mixed>|null $additionalInformation
     */
    public function createOutgoingEInvoiceByFile(string $filename, string $xml, ?array $additionalInformation = null): FileUploadResult
    {
        $data = $this->requestMultipart('/api/invoice/documents/outgoing-einvoice-by-file', $filename, $xml, $additionalInformation);
        return FileUploadResult::fromArray(self::asArray($data));
    }

    // ── Yanıtlar (ticari fatura) ────────────────────────────────────────

    /**
     * Gönderdiğiniz ticari faturaya alıcının verdiği yanıt.
     * GET /api/invoice/documents/sent-reply/{companyId}/{invoiceUuid}
     */
    public function getSentReply(int $companyId, string $invoiceUuid): SentReply
    {
        $path = sprintf('/api/invoice/documents/sent-reply/%d/%s', $companyId, rawurlencode($invoiceUuid));
        $data = $this->requestJson('GET', $path);
        return SentReply::fromArray(self::asArray($data));
    }

    /**
     * Gelen ticari faturaya sizin verdiğiniz yanıt.
     * GET /api/invoice/documents/received-reply/{companyId}/{invoiceUuid}
     */
    public function getReceivedReply(int $companyId, string $invoiceUuid): ReceivedReply
    {
        $path = sprintf('/api/invoice/documents/received-reply/%d/%s', $companyId, rawurlencode($invoiceUuid));
        $data = $this->requestJson('GET', $path);
        return ReceivedReply::fromArray(self::asArray($data));
    }

    /**
     * Gelen (ticari) e-Faturayı yanıtlar.
     * POST /api/invoice/documents/sent-reply
     *
     * @param array{invoiceUuid: string, responseType: string, note: string, companyId: int} $reply
     */
    public function replyIncomingEInvoice(array $reply): void
    {
        $this->requestJson('POST', '/api/invoice/documents/sent-reply', $reply);
    }

    /**
     * Gelen e-Faturaları arar.
     * POST /api/invoice/documents/incoming-einvoice/search
     *
     * @return SearchResponse<Invoice>
     */
    public function searchIncomingEInvoice(SearchRequest $request): SearchResponse
    {
        $data = $this->requestJson('POST', '/api/invoice/documents/incoming-einvoice/search', $request);
        return SearchResponse::fromArray(self::asArray($data), static fn (array $item): Invoice => Invoice::fromArray($item));
    }

    // ── Mükellef ────────────────────────────────────────────────────────

    /**
     * VKN/TCKN için e-Fatura mükellef kaydı (PK/alias) sorgular.
     * GET /api/invoice/taxpayers/{taxId}
     *
     * @return Taxpayer[]
     */
    public function getTaxPayersByTaxId(string $taxId, bool $showDeleted = false): array
    {
        $path = '/api/invoice/taxpayers/' . rawurlencode($taxId);
        if ($showDeleted) {
            $path .= '?showDeleted=true';
        }
        $data = $this->requestJson('GET', $path);
        $rows = self::asArray($data);
        $out = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $out[] = Taxpayer::fromArray($row);
            }
        }
        return $out;
    }

    /**
     * Tüm mükellef listesinin (zip) indirme bağlantısı.
     * GET /api/invoice/taxpayers/download
     *
     * DİKKAT: bu uç text/plain DEĞİL, `application/json` üretir — text/plain
     * ile istenirse API `406 Not Acceptable` döner. Yanıt gövdesi sürüme göre
     * düz URL stringi veya `{url|downloadUrl|link: …}` nesnesi olabildiği için
     * esnek ayrıştırılır.
     */
    public function getAllTaxpayersDownloadUrl(): string
    {
        $response = $this->send('GET', '/api/invoice/taxpayers/download', null, 'application/json', retried: false);

        return self::extractDownloadUrl($response->body);
    }

    /**
     * İndirme ucu gövdesinden URL'i esnek çıkarır: düz metin, JSON string veya
     * bilinen anahtarları taşıyan nesne. Boş gövde → ''.
     */
    private static function extractDownloadUrl(string $body): string
    {
        $body = trim($body);
        if ($body === '') {
            return '';
        }

        $decoded = json_decode($body, true);
        if (is_string($decoded)) {
            return trim($decoded);
        }
        if (is_array($decoded)) {
            foreach (['url', 'downloadUrl', 'download_url', 'link', 'fileUrl', 'file_url'] as $key) {
                if (isset($decoded[$key]) && is_string($decoded[$key])) {
                    return trim($decoded[$key]);
                }
            }
        }

        return $body;
    }

    // ── Belge indirme ───────────────────────────────────────────────────

    /**
     * Belge için SÜRESİZ indirme bağlantısı ister (govde text/plain).
     * POST /api/invoice/documents/download/permanent-url
     */
    public function getPermanentDocumentDownloadUrl(DocumentDownloadRequest $request): string
    {
        return $this->requestText('POST', '/api/invoice/documents/download/permanent-url', $request);
    }

    /**
     * Belge için KISA SÜRELİ indirme bağlantısı ister (govde text/plain).
     * POST /api/invoice/documents/download
     */
    public function getTemporaryDocumentDownloadUrl(DocumentDownloadRequest $request): string
    {
        return $this->requestText('POST', '/api/invoice/documents/download', $request);
    }

    // ── Partner (pazaryeri entegratörü) ─────────────────────────────────

    /**
     * Kalan kontör (kredi) — yalnızca pazaryeri entegratörü hesapları.
     * GET /api/invoice/partners/{partnerId}/credits/remaining/customers/{partnerCustomerId}
     */
    public function getRemainingCreditByCustomerId(int $partnerId, int $partnerCustomerId): RemainingCredit
    {
        $path = sprintf('/api/invoice/partners/%d/credits/remaining/customers/%d', $partnerId, $partnerCustomerId);
        $data = $this->requestJson('GET', $path);
        return RemainingCredit::fromArray(self::asArray($data));
    }

    /**
     * Mükellefin ürün/hizmet başvuru durumu — yalnızca pazaryeri entegratörleri.
     * GET /api/invoice/partners/{partnerId}/application-status/by-tax-id/{taxId}
     */
    public function getApplicationStatusByTaxId(int $partnerId, string $taxId): ApplicationStatus
    {
        $path = sprintf('/api/invoice/partners/%d/application-status/by-tax-id/%s', $partnerId, rawurlencode($taxId));
        $data = $this->requestJson('GET', $path);
        return ApplicationStatus::fromArray(self::asArray($data));
    }

    // ── Alt yapı ────────────────────────────────────────────────────────

    /**
     * JSON istek; 401 → tek signIn + tek retry; govde parse edilemezse ham
     * govdeyi tasiyan ApiRequestFailed (2xx yanit yan etki yaratmis olabilir).
     *
     * @param RequestPayload|array<string, mixed>|null $body
     */
    private function requestJson(string $method, string $path, RequestPayload|array|null $body = null): mixed
    {
        $payload = $this->encodeBody($body);
        $response = $this->send($method, $path, $payload, 'application/json', retried: false);

        if ($response->json() === null && trim($response->body) !== '') {
            // 2xx yanit basarili bir islemi temsil edebilir (ör. fatura olusturuldu);
            // ham govdeyi kaybetmeden tasi.
            throw ApiRequestFailed::fromResponse(
                $response->status,
                $response->body,
                $method,
                $path,
                $response->headers,
            );
        }

        return $response->json();
    }

    /**
     * Basarili yaniti duz metin (text/plain) donen uçlar (indirme URL'leri).
     *
     * @param RequestPayload|array<string, mixed>|null $body
     */
    private function requestText(string $method, string $path, RequestPayload|array|null $body = null): string
    {
        $payload = $this->encodeBody($body);
        $response = $this->send($method, $path, $payload, 'text/plain', retried: false);
        return trim($response->body);
    }

    /**
     * @param string|null $payload Hazır JSON govde (null → govde yok)
     */
    private function send(string $method, string $path, ?string $payload, string $accept, bool $retried): HttpResponse
    {
        $this->ensureAccessToken();

        $response = $this->transport->request(
            $method,
            $this->config->url($path),
            $this->headers(authorized: true, accept: $accept, jsonBody: $payload !== null),
            $payload,
        );

        if ($response->status === 401 && !$retried) {
            // Token'i bir kez yenile + isteği bir kez tekrarla.
            $this->logger?->info('trendyol-efaturam: 401 → token yenileniyor', ['path' => $path]);
            $this->invalidateToken();
            $this->signIn();

            return $this->send($method, $path, $payload, $accept, retried: true);
        }

        if ($response->status === 401) {
            throw new AuthorizationExpired(
                sprintf('trendyol-efaturam: %s %s: token yenileme sonrası da 401 — kimlik bilgilerini kontrol edin: %s', $method, $path, $response->body),
                $response->status,
                $response->body,
                $path,
                $method,
                $response->headers,
            );
        }

        if ($response->status >= 400) {
            throw ApiRequestFailed::fromResponse(
                $response->status,
                $response->body,
                $method,
                $path,
                $response->headers,
            );
        }

        return $response;
    }

    /**
     * multipart/form-data govdesi kurar (invoiceFile + opsiyonel
     * additionalInformation JSON alani) ve 401 tek retry ile gonderir.
     *
     * @param array<string, mixed>|null $additionalInformation
     */
    private function requestMultipart(string $path, string $filename, string $xml, ?array $additionalInformation): mixed
    {
        return $this->sendMultipart($path, $filename, $xml, $additionalInformation, retried: false);
    }

    /**
     * @param array<string, mixed>|null $additionalInformation
     */
    private function sendMultipart(string $path, string $filename, string $xml, ?array $additionalInformation, bool $retried): mixed
    {
        $this->ensureAccessToken();

        $boundary = '----centerium-tyef-' . bin2hex(random_bytes(8));
        $body = self::buildMultipartBody($boundary, $filename, $xml, $additionalInformation);

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'multipart/form-data; boundary=' . $boundary,
        ];
        $scheme = $this->authScheme !== '' ? $this->authScheme . ' ' : '';
        $headers[$this->authHeader] = $scheme . $this->accessToken;

        $response = $this->transport->request('POST', $this->config->url($path), $headers, $body);

        if ($response->status === 401 && !$retried) {
            $this->invalidateToken();
            $this->signIn();
            return $this->sendMultipart($path, $filename, $xml, $additionalInformation, retried: true);
        }

        if ($response->status === 401) {
            throw new AuthorizationExpired(
                sprintf('trendyol-efaturam: POST %s: token yenileme sonrası da 401: %s', $path, $response->body),
                $response->status,
                $response->body,
                $path,
                'POST',
                $response->headers,
            );
        }

        if ($response->status >= 400) {
            throw ApiRequestFailed::fromResponse(
                $response->status,
                $response->body,
                'POST',
                $path,
                $response->headers,
            );
        }

        $json = $response->json();
        if ($json === null) {
            return [];
        }
        return $json;
    }

    /** @param array<string, mixed>|null $additionalInformation */
    private static function buildMultipartBody(string $boundary, string $filename, string $xml, ?array $additionalInformation): string
    {
        $body = "--{$boundary}\r\n"
            . sprintf("Content-Disposition: form-data; name=\"invoiceFile\"; filename=\"%s\"\r\n", $filename)
            . "Content-Type: text/xml\r\n\r\n"
            . $xml . "\r\n";

        if ($additionalInformation !== null && $additionalInformation !== []) {
            $body .= "--{$boundary}\r\n"
                . "Content-Disposition: form-data; name=\"additionalInformation\"\r\n\r\n"
                . json_encode($additionalInformation, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\r\n";
        }

        return $body . "--{$boundary}--\r\n";
    }

    /**
     * @return array<string, string>
     */
    private function headers(bool $authorized, string $accept, bool $jsonBody): array
    {
        $headers = ['Accept' => $accept];
        if ($jsonBody) {
            $headers['Content-Type'] = 'application/json';
        }
        if ($authorized && $this->accessToken !== '') {
            $scheme = $this->authScheme !== '' ? $this->authScheme . ' ' : '';
            $headers[$this->authHeader] = $scheme . $this->accessToken;
        }
        return $headers;
    }

    /** @param RequestPayload|array<string, mixed>|null $body */
    private function encodeBody(RequestPayload|array|null $body): ?string
    {
        if ($body === null) {
            return null;
        }
        if ($body instanceof RequestPayload) {
            $body = $body->toArray();
        }
        return json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private static function asArray(mixed $data): array
    {
        return is_array($data) ? $data : [];
    }

    /** Yardimci: Status enum'unun string/int parse'i (test edilebilirlik). */
    public static function parseStatus(mixed $value): ?Status
    {
        return Status::fromMixed($value);
    }
}
