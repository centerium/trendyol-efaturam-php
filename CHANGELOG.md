# Changelog

## Unreleased

- **`getAllTaxpayersDownloadUrl()` artık `Accept: application/json` gönderir** — uç `text/plain` ile istenince `406 Not Acceptable` dönüyordu. Yanıt gövdesi esnek ayrıştırılır (düz URL stringi, JSON string veya `{url|downloadUrl|link|fileUrl}` nesnesi).
- **Kimlik otomatik çözümü:** `Config->companyId` ve `Config->userId` artık `int|null`. Değer verilmediğinde signIn token'ının JWT claim'lerinden çözülür: `privs` neslesinin ANAHTARI → `companyId`, `sub` → `userId` (canlı hesapla doğrulanmış biçim). Yeni API: `TrendyolEfaturamClient::effectiveCompanyId()` / `effectiveUserId()` / `identity()`, `ValueObjects\IdentityClaims`, `Support\Jwt` (imza doğrulaması yapmaz, yalnızca payload okur), `SignInResult->claims` + `->identity()`.
- Çok firmalı token veya claim'siz token çözülemezse `Exception\IdentityNotResolved` (Config'e sabitleme gerektiğini söyler).

## 0.1.0

- İlk sürüm: Trendyol E-Faturam API istemcisi (framework-bağımsız çekirdek).
- `signIn` + yanıt header'larından token tespiti (`X-Access-Token` doğrulanmış; aday header listesi + ham header saklama).
- e-Arşiv ve giden e-Fatura oluşturma (JSON + UBL XML by-file), durum, e-Arşiv iptal, e-Fatura resend.
- Mükellef sorgusu, belge indirme URL'leri (geçici/kalıcı, `text/plain` gövde), yanıtlar (sent/received reply), gelen e-Fatura arama, partner kontör/başvuru uçları.
- 401 → tek token yenileme + tek retry; ikinci 401 → `AuthorizationExpired`.
- Tüm para alanları kuruş (int); `Support\Money` tek dönüşüm noktası.
- Production'da doğrulanmış zorunlu alan davranışları: `hasExchange`, `calculationRate`, `totalDiscountAmount`, `allowanceTotalAmount`, `percent`, `taxUnitPrice` sıfır değeriyle açıkça gönderilir; `invoiceLines[].totalTax` doldurulur.
- `status` alanı string ("20") ve int (20) olarak parse edilir.
- `Config::$signinLockTtl` — `TokenLock` kullanılırken paralel `signIn` yarışını sınırlar.
