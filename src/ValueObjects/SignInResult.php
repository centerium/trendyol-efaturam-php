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
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $claims   token'in JWT payload claim'lari
     *                                        (`sub` = userId, `privs` anahtarı = companyId)
     */
    public function __construct(
        public readonly int $expiresIn,
        public readonly string $accessToken,
        public readonly string $refreshToken,
        public readonly array $headers = [],
        public readonly array $claims = [],
    ) {
    }

    /** Claim'lardan tipli erişim (userId/companyId tespiti). */
    public function identity(): IdentityClaims
    {
        return $this->claims !== []
            ? IdentityClaims::fromClaims($this->claims)
            : IdentityClaims::fromToken($this->accessToken);
    }
}
