<?php

declare(strict_types=1);

/**
 * Uctan uca ornek: signIn → e-Arsiv fatura → durum → PDF indirme URL'i → iptal.
 *
 * Bu dosya CALISTIRILABILIR ama canli API'ye istek atar; bu yuzden kimlik
 * bilgileri ortam degiskenlerinden alinir ve isaretlenmeden calistirilmaz:
 *
 *   TRENDYOL_EFATURAM_EMAIL=... TRENDYOL_EFATURAM_PASSWORD=... \
 *   TRENDYOL_EFATURAM_COMPANY_ID=91736000001 TRENDYOL_EFATURAM_USER_ID=88114 \
 *   php example.php --run
 *
 * Transport olarak ext-curl tabanli minik bir uygulama kullanilir — paketin
 * cekirdegi curl GORMEZ; uretim entegrasyonunda Hyperf/Guzzle adapteri kullanin.
 */

use Centerium\TrendyolEfaturam\Config;
use Centerium\TrendyolEfaturam\Contracts\Transport;
use Centerium\TrendyolEfaturam\Enums\DocumentType;
use Centerium\TrendyolEfaturam\Enums\FileExtension;
use Centerium\TrendyolEfaturam\Enums\InvoiceType;
use Centerium\TrendyolEfaturam\Enums\InvoiceTypeCode;
use Centerium\TrendyolEfaturam\Enums\Source;
use Centerium\TrendyolEfaturam\Enums\Status;
use Centerium\TrendyolEfaturam\Requests\CancelEArchiveRequest;
use Centerium\TrendyolEfaturam\Requests\CreateInvoiceRequest;
use Centerium\TrendyolEfaturam\Requests\DocumentDownloadRequest;
use Centerium\TrendyolEfaturam\Requests\InvoiceInfo;
use Centerium\TrendyolEfaturam\Requests\InvoiceLine;
use Centerium\TrendyolEfaturam\Requests\InvoiceTotal;
use Centerium\TrendyolEfaturam\Requests\RecipientInfo;
use Centerium\TrendyolEfaturam\Support\Money;
use Centerium\TrendyolEfaturam\Support\TaxSummaryBuilder;
use Centerium\TrendyolEfaturam\TrendyolEfaturamClient;
use Centerium\TrendyolEfaturam\ValueObjects\HttpResponse;

require __DIR__ . '/vendor/autoload.php';

$curlTransport = new class implements Transport {
    public function request(string $method, string $url, array $headers = [], ?string $body = null): HttpResponse
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('curl başlatılamadı.');
        }
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            // Ag hatasi → HTTP 0 (cagiran taraf hata daliyla ele alir)
            return new HttpResponse(0, (string) json_encode(['error' => 'connection_error', 'message' => $err]));
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $rawHeaders = substr((string) $raw, 0, $headerSize);
        $rawBody = substr((string) $raw, $headerSize);

        $flat = [];
        foreach (explode("\r\n", $rawHeaders) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $flat[trim($name)] = trim($value);
            }
        }

        return new HttpResponse($status, (string) $rawBody, $flat);
    }
};

if (($argv[1] ?? '') !== '--run') {
    echo "Bu dosya canli API'ye istek atar. Onaylamak için sona --run ekleyin.\n";
    echo "Ornek: TRENDYOL_EFATURAM_EMAIL=... TRENDYOL_EFATURAM_PASSWORD=... php example.php --run\n";
    exit(0);
}

// companyId/userId BOS birakilabilir (null) — signIn sonrasi token claim'lerinden
// (`privs` anahtari / `sub`) otomatik cozulur. Zorla sabitlemek icin env verin.
$envInt = static fn (string $name): ?int => ($v = getenv($name)) !== false && $v !== '' ? (int) $v : null;

$config = new Config(
    baseUrl: getenv('TRENDYOL_EFATURAM_BASE_URL') ?: Config::PROD_BASE_URL,
    email: (string) getenv('TRENDYOL_EFATURAM_EMAIL'),
    password: (string) getenv('TRENDYOL_EFATURAM_PASSWORD'),
    companyId: $envInt('TRENDYOL_EFATURAM_COMPANY_ID'),
    userId: $envInt('TRENDYOL_EFATURAM_USER_ID'),
    source: Source::Portal,
);

$client = new TrendyolEfaturamClient($config, $curlTransport);

// 1) Giris — token yanit header'larindan otomatik tespit edilir.
$signIn = $client->signIn();
printf("signIn: expiresIn=%d token=%s\n", $signIn->expiresIn, $signIn->accessToken !== '' ? '[bulundu]' : '[BULUNAMADI!]');
if ($signIn->accessToken === '') {
    echo "Ham header'lari inceleyip CANDIDATE_ACCESS_TOKEN_HEADERS'i guncelleyin:\n";
    print_r($signIn->headers);
    exit(1);
}

// Token claim'lerinden cozulen kimlik (panelde gosterilmez, tek kaynak token'dir).
$companyId = $client->effectiveCompanyId();
$userId = $client->effectiveUserId();
printf("kimlik: companyId=%d userId=%d\n", $companyId, $userId);

// 2) e-Arsiv faturasi: 100 adet x 1.00 TL, KDV %20 (bilinen smoke senaryosu).
$taxable = Money::toKurus(100.00);
$lineTax = TaxSummaryBuilder::singleKdv($taxable, 20.0);

$invoice = $client->createEArchive(new CreateInvoiceRequest(
    autoInvoiceId: true,
    companyId: $companyId,
    userId: $userId,
    source: $config->source,
    recipientInfo: new RecipientInfo(
        taxId: '11111111111',
        countryCode: 'TR',
        city: 'İSTANBUL',
        district: 'KADIKÖY',
        address: 'Test Mahallesi Test Sokak No:1',
        postalCode: '34700',
        phone: '5551234567',
        email: 'test@example.com',
        name: 'Ahmet',
        surname: 'Yılmaz',
    ),
    invoiceInfo: new InvoiceInfo(
        invoiceType: InvoiceType::EArsivFatura,
        invoiceTypeCode: InvoiceTypeCode::Satis,
    ),
    invoiceLines: [
        new InvoiceLine(
            unitCode: 'C62',
            quantity: 100.0,
            totalAmount: $taxable,
            taxAmount: $lineTax->totalTaxAmount,
            taxableAmount: $taxable,
            taxPercent: 20.0,
            itemName: 'Davetiye',
            unitPriceAmount: Money::toKurus(1.00),
            taxName: 'KDV',
            totalTax: $lineTax,
        ),
    ],
    totalTax: $lineTax,
    invoiceTotal: new InvoiceTotal(
        lineExtensionAmount: $taxable,
        taxExclusiveAmount: $taxable,
        taxInclusiveAmount: $taxable + $lineTax->totalTaxAmount,
        payableAmount: $taxable + $lineTax->totalTaxAmount,
    ),
    localReferenceId: 'EXAMPLE-' . date('YmdHis'),
));

printf(
    "fatura: invoiceId=%s uuid=%s status=%s\n",
    $invoice->invoiceId,
    $invoice->invoiceUuid,
    $invoice->status?->name ?? (string) ($invoice->raw['status'] ?? '?'),
);

// 3) Durum sorgusu (status string "20" ya da int 20 dönebilir — ikisini de parse eder).
$status = $client->getEArchiveStatus($invoice->invoiceUuid);
printf("durum: %s\n", $status->status instanceof Status ? $status->status->name : 'bilinmiyor');

// 4) Kalici PDF indirme URL'i (govde text/plain).
$pdfUrl = $client->getPermanentDocumentDownloadUrl(new DocumentDownloadRequest(
    documentType: DocumentType::EArchive,
    fileExtension: FileExtension::PDF,
    documentUuid: $invoice->invoiceUuid,
    companyId: $companyId,
));
printf("pdf url: %s\n", $pdfUrl);

// 5) Temizlik: e-Arsiv faturasini iptal et.
$client->cancelEArchive(new CancelEArchiveRequest(
    invoiceUuid: $invoice->invoiceUuid,
    companyId: $companyId,
));
echo "iptal edildi.\n";
