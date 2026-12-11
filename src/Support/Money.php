<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Support;

use Centerium\TrendyolEfaturam\Exception\InvalidAmountException;

/**
 * Para dönüşümlerinin TEK noktasi.
 *
 * Trendyol E-Faturam API'sinde TUM para alanlari KURUS (int). Float'i dogrudan
 * göndermek YASAK — yuvarlama sapmasi ve `500 Internal Server Error` riski.
 * Bu sinif disinda para alani üreten kod yazilmamali.
 */
final class Money
{
    /**
     * TL cinsinden float degeri kuruşa çevirir (114.55 → 11455).
     *
     * float taban noktasal hataya karsi once 100 ile carparak, sonra
     * PHP_ROUND_HALF_UP ile yuvarlar. Negatif miktar reddedilir.
     *
     * @throws InvalidAmountException
     */
    public static function toKurus(float|int|string $amount): int
    {
        if (is_string($amount)) {
            $amount = (float) str_replace(',', '.', trim($amount));
        }

        if (is_nan((float) $amount) || is_infinite((float) $amount)) {
            throw new InvalidAmountException('Geçersiz para değeri: sayı değil.');
        }

        if ($amount < 0) {
            throw new InvalidAmountException(sprintf('Para değeri negatif olamaz: %s', $amount));
        }

        $kurus = (int) round(((float) $amount) * 100, 0, PHP_ROUND_HALF_UP);

        if ($kurus > PHP_INT_MAX / 1000) {
            throw new InvalidAmountException(sprintf('Para değeri taşmaya çok yakın: %s', $amount));
        }

        return $kurus;
    }

    /**
     * Kuruşu TL'ye çevirir (11455 → 114.55).
     *
     * Yalnizca gosterim/raponlama icin — API'ye HICBIR ZAMAN float TL gönderilmez.
     */
    public static function fromKurus(int $kurus): float
    {
        if ($kurus < 0) {
            throw new InvalidAmountException(sprintf('Kuruş değeri negatif olamaz: %d', $kurus));
        }

        return round($kurus / 100, 2);
    }

    /**
     * Kuruş toplamasi (float toplama hatasini imkansiz kilar).
     *
     * @param int[] $amounts
     */
    public static function sumKurus(array $amounts): int
    {
        $sum = 0;
        foreach ($amounts as $amount) {
            if (!is_int($amount)) {
                throw new InvalidAmountException('sumKurus() yalnızca int (kuruş) kabul eder.');
            }
            $sum += $amount;
        }
        return $sum;
    }
}
