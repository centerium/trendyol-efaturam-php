# Katkı Rehberi

Katkılarınız hoş karşılanır — bug fix, yeni uç nokta, dokümantasyon, test…

## Geliştirme ortamı

1. Depoyu klonlayın ve bağımlılıkları kurun:

   ```bash
   git clone https://github.com/centerium/trendyol-efaturam-php.git
   cd trendyol-efaturam-php
   git config core.hooksPath .githooks
   composer install
   ```

2. Değişikliklerinizi yapın. Kurallar:
   - **Çekirdek dik kuralı:** `src/` içine HTTP istemcisi (Guzzle/curl), framework
     (Hyperf/Swoole) veya ORM (Eloquent) bağımlılığı EKLENEMEZ. Yeni bir gereksinim
     varsa `Contracts/` altına arayüz koyun, uygulaması çağırana bırakılsın.
   - Tüm para alanları **kuruş (int)**; dönüşüm yalnızca `Support\Money` üzerinden.
   - KDV özetleri yalnızca `Support\TaxSummaryBuilder` ile üretilir.
   - Yeni API uçları için hem `TrendyolEfaturamClient` metodu hem `EndpointsTest`
     içinde yol/gövde testi ekleyin.

3. Test ve analizi çalıştırın (ikisi de geçmeden PR açmayın):

   ```bash
   composer test      # PHPUnit — ağa çıkmaz
   composer analyse   # PHPStan level 6
   ```

## PR akışı

- Mümkünse önce issue açın (küçük düzeltmeler için gerekmez).
- PR açıklamasında *ne* ve *neden* net olsun; API davranışına dair yeni bir bulgu
  (ör. dokümante olmayan zorunlu alan) ekliyorsanız bunu README'nin
  "Üretimde doğrulanmış davranışlar" bölümüne de işleyin.
- Davranış değişimlerinde `CHANGELOG.md`'e "Unreleased" girdisi ekleyin.

## Sürümleme

SemVer. `main` korunabilir olmalı; sürüm yayınlanırken `vMAJOR.MINOR.PATCH`
etiketi atılır ve `CHANGELOG.md` güncellenir.
