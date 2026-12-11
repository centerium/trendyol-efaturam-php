# Trendyol E-Faturam PHP İstemcisi

[![Tests](https://github.com/centerium/trendyol-efaturam-php/actions/workflows/tests.yml/badge.svg)](https://github.com/centerium/trendyol-efaturam-php/actions/workflows/tests.yml)
[![PHPStan](https://img.shields.io/badge/PHPStan-level%206-brightgreen.svg)](phpstan.neon)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb3.svg)](#kurulum)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

[Trendyol E-Faturam](https://developers.trendyol.com/) API'si için **framework-bağımsız** PHP istemcisi: e-Arşiv ve giden e-Fatura oluşturma, GİB durum takibi, iptal, resend, belge indirme URL'leri, mükellef sorgusu.

- **Sıfır bağımlılık:** çekirdek (`src/`) yalnızca `psr/log` görür. Guzzle/Hyperf/Swoole/Eloquent **import etmez** — HTTP, token saklama ve kilit mekanizması `Contracts/` arayüzleridir, uygulamalarını siz enjekte edersiniz.
- **Production'da doğrulanmış:** dokümanda yazmayan zorunlu alan davranışları (aşağıdaki [tabloya](#-üretimde-doğrulanmış-davranışlar)) istemci sizin yerinize uygular.
- **Ağa çıkmayan testler:** 68 test / 262 assertion, sahte `Transport` ile; `composer test` saniyeler içinde koşar.

> ⚠️ Bu paket **resmi değildir**; Trendyol E-Faturam API'sini kullanan bağımsız bir topluluk/üretim paketidir. Trendyol ve E-Faturam ilgili şirketlerin ticari markalarıdır.

## Kurulum

```bash
composer require centerium/trendyol-efaturam-php
```

> Paket Packagist'te değilse deposunuza VCS repository olarak ekleyin:
>
> ```json
> "repositories": [
>     { "type": "vcs", "url": "https://github.com/centerium/trendyol-efaturam-php" }
> ],
> "require": {
>     "centerium/trendyol-efaturam-php": "^0.1"
> }
> ```

Gereksinimler: PHP ≥ 8.1, `ext-json`. (`ext-curl` yalnızca `example.php` içindir; çekirdek curl gerektirmez.)

## Hızlı başlangıç

```php
use Centerium\TrendyolEfaturam\Config;
use Centerium\TrendyolEfaturam\TrendyolEfaturamClient;

$config = new Config(
    baseUrl: Config::PROD_BASE_URL,          // veya Config::STAGE_BASE_URL
    email: 'api-kullanicisi@ornek.com',      // Bireysel Kullanıcı (API) hesabı
    password: '***',
    // companyId/userId BOŞ BIRAKILABİLİR — signIn token'ının JWT claim'lerinden
    // otomatik çözülür (`privs` anahtarı = companyId, `sub` = userId).
    // Trendyol bu değerleri hiçbir panelde göstermez; sabitlemek zorunda değilsiniz.
    companyId: null,                         // veya 91736000001
    userId: null,                            // veya 88114
    prefix: 'ABC',                           // 3 hane seri ön eki (opsiyonel)
);

$client = new TrendyolEfaturamClient($config, $transport); // Contracts\Transport uygulamanız
$client->signIn();

// Claim'lerden çözülen kimlik (Config değeri önceliklidir):
$companyId = $client->effectiveCompanyId();  // int — çözülemezse IdentityNotResolved
$userId = $client->effectiveUserId();
// Ham claim seti (çok firmalı hesapta kullanıcı seçtirin):
$client->identity()->companyIds;             // list<string> — privs anahtarları
```

### Fatura kesme (e-Arşiv)

```php
use Centerium\TrendyolEfaturam\Enums\{InvoiceType, InvoiceTypeCode, Source};
use Centerium\TrendyolEfaturam\Requests\{CreateInvoiceRequest, InvoiceInfo, InvoiceLine, InvoiceTotal, RecipientInfo};
use Centerium\TrendyolEfaturam\Support\{Money, TaxSummaryBuilder};

$tax = TaxSummaryBuilder::singleKdv(taxableAmount: Money::toKurus(100.00), percent: 20);

$invoice = $client->createEArchive(new CreateInvoiceRequest(
    companyId: $companyId,   // $client->effectiveCompanyId()
    userId: $userId,         // $client->effectiveUserId()
    source: Source::Portal,
    recipientInfo: new RecipientInfo(
        taxId: '11111111111', countryCode: 'TR', city: 'İSTANBUL', district: 'KADIKÖY',
        address: 'Test Mah. Test Sokak No:1', postalCode: '34700',
        phone: '5551234567', email: 'musteri@ornek.com', name: 'Ahmet', surname: 'Yılmaz',
    ),
    invoiceInfo: new InvoiceInfo(
        invoiceType: InvoiceType::EArsivFatura,
        invoiceTypeCode: InvoiceTypeCode::Satis,
    ),
    invoiceLines: [new InvoiceLine(
        unitCode: 'C62', quantity: 100.0,
        totalAmount: Money::toKurus(100.00), taxAmount: $tax->totalTaxAmount,
        taxableAmount: Money::toKurus(100.00), taxPercent: 20.0, itemName: 'Davetiye',
        unitPriceAmount: Money::toKurus(1.00), taxName: 'KDV', totalTax: $tax,
    )],
    totalTax: $tax,
    invoiceTotal: new InvoiceTotal(
        lineExtensionAmount: Money::toKurus(100.00),
        taxExclusiveAmount: Money::toKurus(100.00),
        taxInclusiveAmount: Money::toKurus(120.00),
        payableAmount: Money::toKurus(120.00),
    ),
));

$status = $client->getEArchiveStatus($invoice->invoiceUuid); // GİB süreci: 30 → 205
```

Çalıştırılabilir uçtan uca örnek (signIn → fatura → durum → PDF → iptal): [`example.php`](example.php).

## 💰 Kuruş kuralı

API'deki **tüm para alanları kuruş (int)** türündendir. Float TL göndermek yasaktır; dönüşümün tek noktası `Support\Money`:

```php
use Centerium\TrendyolEfaturam\Support\Money;

Money::toKurus(114.55);   // 11455
Money::fromKurus(11455);  // 114.55 (yalnızca gösterim için)
```

KDV özetlerini elle hesaplamayın — `TaxSummaryBuilder::singleKdv()` / `merge()` kullanın. Satır ve fatura düzeyi `TaxSummary` tutarsızsa API `500` döner.

## 🔌 Adapter sözleşmeleri

Çekirdek dik kuralı: `src/`, uygulama iskeletinden bağımsız kalır. Üç arayüzü uygulayın:

| Sözleşme | Sorumluluk | İpucu |
|---|---|---|
| `Contracts\Transport` | `request(method, url, headers, body): HttpResponse` | Swoole/RoadRunner'da coroutine-uyumlu HTTP istemcinizi sarın |
| `Contracts\TokenStore` | `find/save/delete(configId, AccessToken)` | Token'ı **şifreli** saklayın; `configId` çok kiracılı anahtardır |
| `Contracts\TokenLock` | `runExclusive(key, ttl, fn)` | Paralel `signIn` yarışını engeller (Redis `SET NX EX` yeterli) |

`TokenStore`/`TokenLock` vermezseniz token yalnızca bellekte yaşar (her süreç yeni signIn eder).

## 🔑 Token davranışı

- Token `POST /api/auth/signin` yanıtının **header**'larında döner: `X-Access-Token` / `X-Refresh-Token` (dokümante değildir). Aday header listesi `TrendyolEfaturamClient::CANDIDATE_ACCESS_TOKEN_HEADERS` içindedir; ham header'lar `SignInResult->$headers` ve `client->lastSignInHeaders()` ile saklanır.
- Sonraki istekler `Authorization: Bearer <token>` taşır.
- API'de dokümante **refresh ucu yoktur**; 401 → token bir kez yenilenir (yeniden signIn) + istek bir kez tekrarlanır; yine 401 → `AuthorizationExpired`.

## 🧪 Durum kodları

`Enums\Status` — GİB yanıt semantiği:

| Kod | Anlam |
|---|---|
| `10` / `20` / `40` / `50` | Beklemede (kuyuya devam) |
| `30` | e-Arşiv'de **nihai** başarılı; e-Fatura'da **ara** durum |
| `205` | Nihai tamam (PDF indirilebilir) |
| `305` | İptal edildi |
| `29` / `105` / `405` | Hata |

API `status` alanını bazen string (`"20"`) bazen int döner → `Status::fromMixed()` kullanın.

## 🛠 Üretimde doğrulanmış davranışlar

API dokümanında yazmayan, canlı hesapla doğrulanmış zorunluluklar (istemci bunları sizin yerinize uygular; ham gövde kurarsanız aynıları yapın):

- `currencyInfo` gönderiliyorsa `hasExchange` ve `calculationRate` **mutlaka** gönderilir (sıfır değeri açıkça) — eksikse API 500 dönüyor.
- `invoiceLines[].totalTax` doldurulmalı (eksik → production 500).
- `invoiceLines[].totalDiscountAmount`, `invoiceTotal.allowanceTotalAmount`, `subTotalTaxes[].percent`, `taxUnitPrice` → sıfır değeri açıkça gönderilir.
- Tarihler düz string (API ISO date ve RFC3339 karıştırıyor) → `DateTimeImmutable` serialize ETMEYİN.

## 📡 Uç noktalar

| Grup | Metot | Yol |
|---|---|---|
| Auth | `signIn()` | `POST /api/auth/signin` |
| Mükellef | `getTaxPayersByTaxId()` | `GET /api/invoice/taxpayers/{taxId}` |
| Mükellef | `getAllTaxpayersDownloadUrl()` | `GET /api/invoice/taxpayers/download` — `Accept: application/json` (text/plain → 406) |
| e-Arşiv | `createEArchive()` / `createEArchiveByFile()` | `POST /api/invoice/documents/earchive(-by-file)` |
| e-Arşiv | `getEArchiveStatus()` / `cancelEArchive()` | `GET .../earchive/status/{uuid}`, `POST .../earchive/cancel` |
| e-Fatura | `createOutgoingEInvoice()` / `...ByFile` / `getOutgoingEInvoiceStatus()` / `reSendOutgoingEInvoice()` | `POST/GET /api/invoice/documents/outgoing-einvoice*` |
| Yanıtlar | `getSentReply()` / `getReceivedReply()` / `replyIncomingEInvoice()` / `searchIncomingEInvoice()` | `/api/invoice/documents/*` |
| İndirme | `getPermanentDocumentDownloadUrl()` / `getTemporaryDocumentDownloadUrl()` | `POST /api/invoice/documents/download[/permanent-url]` |
| Partner | `getRemainingCreditByCustomerId()` / `getApplicationStatusByTaxId()` | `/api/invoice/partners/*` |

## ⚠️ Bilinen sınırlar

- e-Fatura (TEMEL/TICARİ) iptal ucu API'de yok; iptal yalnızca e-Arşiv için var (`cancelEArchive`).
- `localReferenceId` idempotent ama kurtarma ucu yok (`recoverByExternalKey` → null).
- Stage ortamının gerçek bir test gateway olduğu canlı hesapla doğrulanmadı.
- Refresh token akışı dokümante değil — `refresh_token` yalnızca saklanır, yenileme ucu yok.

## Ortamlar

| Ortam | Base URL |
|---|---|
| Stage (test) | `https://stage-apigateway.trendyolefaturam.com` |
| Production | `https://apigateway.trendyolecozum.com` |

## Test & analiz

```bash
composer install
composer test      # PHPUnit — ağa çıkmaz, sahte Transport kullanır
composer analyse   # PHPStan level 6
```

## Katkı

PR ve issue karşılanır: [CONTRIBUTING.md](CONTRIBUTING.md). Güvenlik açığı için: [SECURITY.md](SECURITY.md).

## Sorumluluk reddi

Bu paket üretim senaryolarında doğrulanmış olsa da GİB/Trendyol API davranışları değişebilir; kritik akışlarda kendi entegrasyon testlerinizi yapın. Yasal fatura saklama yükümlülükleri size aittir.

## Lisans

[MIT](LICENSE)
