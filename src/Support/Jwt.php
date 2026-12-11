<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Support;

/**
 * JWT payload okuyucu — IMZA DOGRULAMASI YAPMAZ.
 *
 * Amaç yalnizca kendi aldigimiz token'in claim'larini okumak (companyId/userId
 * tespiti). Bu bir guvenlik dogrulama araci DEGILDIR: imzayi kimse dogrulamadan
 * okuyabilir; buradaki veriyi yetki karari icin degil, teshis/otomatik doldurma
 * icin kullanin.
 */
final class Jwt
{
    /**
     * Token'i `Bearer ` on-eki ve bosluklardan arindirip payload claim'larini dondurur.
     *
     * Gecersiz/okunamayan token → bos dizi (istek akisini kirmaz).
     *
     * @return array<string, mixed>
     */
    public static function claims(string $token): array
    {
        $token = trim($token);
        if (strncasecmp($token, 'Bearer ', 7) === 0) {
            $token = trim(substr($token, 7));
        }

        $segments = explode('.', $token);
        if (count($segments) < 2) {
            return [];
        }

        $json = self::base64UrlDecode($segments[1]);
        if ($json === null || $json === '') {
            return [];
        }

        /** @var mixed $decoded */
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function base64UrlDecode(string $segment): ?string
    {
        $padded = strtr($segment, '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder !== 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);

        return $decoded === false ? null : $decoded;
    }
}
