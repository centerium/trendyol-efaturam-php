<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam;

use Centerium\TrendyolEfaturam\Enums\Source;
use InvalidArgumentException;

/**
 * İstemci yapılandırması — framework bağımsız, salt veri.
 *
 * Kimlik bilgileri (e-posta/parola) yalnizca signIn icin kullanilir;
 * token'lardan farkli olarak loglanmamalidir.
 */
final class Config
{
    /** Stage (test) gateway. */
    public const STAGE_BASE_URL = 'https://stage-apigateway.trendyolefaturam.com';

    /** Production gateway. */
    public const PROD_BASE_URL = 'https://apigateway.trendyolecozum.com';

    /**
     * @param string $baseUrl Ornek: self::STAGE_BASE_URL (sonda / olmadan)
     * @param int $timeout HTTP zaman asimi (saniye)
     * @param Source $source Belgenin olusturuldugu kaynak; pazaryeri
     *                       entegratörleri Source::Partner kullanmali
     * @param string|null $prefix 3 buyuk harf/rakam fatura seri on eki
     * @param int|null $configId TokenStore/TokenLock icin tenant kimligi
     *                           (backend: gateway_trendyol_configs.id)
     * @param int $signinLockTtl signIn kilidinin TTL'i (saniye) — TokenLock
     *                           kullaniliyorsa paralel signIn yarismasini
     *                           sinirlar (backend: trendyol_efaturam.signin_lock_ttl)
     * @param int|null $companyId Fatura kesilecek Trendyol firma ID. NULL →
     *                           token'daki `privs` anahtarindan otomatik cozulur
     *                           (TrendyolEfaturamClient::effectiveCompanyId()).
     *                           Panelde gosterilmez; tek kaynagi token'dir.
     * @param int|null $userId API kullanicisinin Trendyol ID'si. NULL → token'daki
     *                           `sub` claim'inden otomatik cozulur.
     */
    public function __construct(
        public readonly string $baseUrl = self::STAGE_BASE_URL,
        public readonly string $email = '',
        public readonly string $password = '',
        public readonly ?int $companyId = null,
        public readonly ?int $userId = null,
        public readonly Source $source = Source::Portal,
        public readonly ?string $prefix = null,
        public readonly int $timeout = 90,
        public readonly ?int $configId = null,
        /** Token saklama/lock icin anahtar on eki (test'lerde ayrismaz). */
        public readonly string $lockPrefix = 'trendyol_efaturam',
        public readonly int $signinLockTtl = 30,
    ) {
        if ($baseUrl === '') {
            throw new InvalidArgumentException('baseUrl boş bırakılamaz.');
        }
        if ($prefix !== null && preg_match('/^[A-Z0-9]{3}$/', $prefix) !== 1) {
            throw new InvalidArgumentException('prefix 3 büyük harf/rakam olmalı (ör. "ABC").');
        }
    }

    /** Sondaki slash'i atarak tam URL uretir. */
    public function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }

    /**
     * Config kopyasi uzerinde degisiklik (immutable desen).
     *
     * @param array<string, mixed> $changes
     */
    public function with(array $changes): self    {
        $reflection = get_object_vars($this);
        foreach ($changes as $key => $value) {
            if (!array_key_exists($key, $reflection)) {
                throw new InvalidArgumentException(sprintf('Bilinmeyen Config alanı: %s', $key));
            }
            $reflection[$key] = $value;
        }
        return new self(...$reflection);
    }
}
