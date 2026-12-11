<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

/**
 * signIn sonrasi elde edilen token cifti.
 *
 * Trendyol API'de dokümante REFRESH UCU YOKTUR; refresh_token yalnizca ileride
 * kullanilmak uzere saklanir. Süre dolunca tek güvenli yol yeniden signIn.
 */
final class AccessToken
{
    public function __construct(
        public readonly string $accessToken,
        public readonly string $refreshToken = '',
        /** Unix zaman damgasi (saniye); 0 = bilinmiyor. */
        public readonly int $expiresAt = 0,
        public readonly string $lastSignInError = '',
    ) {
    }

    public function isExpired(int $now = 0): bool
    {
        if ($this->expiresAt === 0) {
            return false; // süresi bilinmiyor → denemeye değer
        }
        $now = $now > 0 ? $now : time();
        // 60 sn guvenlik payi
        return $now >= ($this->expiresAt - 60);
    }
}
