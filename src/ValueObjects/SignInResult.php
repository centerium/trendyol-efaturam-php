<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

/**
 * signIn çagrisinin sonucu.
 *
 * API dokümantasyonu token'larin hangi header'larda döndüğünü SÖYLEMEZ; canli
 * hesapla dogrulanan: `X-Access-Token` ve `X-Refresh-Token`. JSON govdesi
 * çıplak bir tamsayidir: token'in geçerlilik süresi (saniye).
 *
 * $headers her zaman HAM yanit header setini taşir — farkli hesap tipleri
 * farkli adlar dönerse teşhis edilebilsin.
 */
final class SignInResult
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly int $expiresIn,
        public readonly string $accessToken,
        public readonly string $refreshToken,
        public readonly array $headers = [],
    ) {
    }
}
