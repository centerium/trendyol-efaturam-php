<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Govdeye gidecek nesnelerin ortak sozlesmesi.
 *
 * `toArray()` JSON govdeye donusturulecek duzenli diziyi donerur.
 * ZORUNLU ALANLAR her zaman anahtar olarak MEVCUTTUR (sifir degeri acikca
 * gonderilir) — canli hesapta dogrulanan: `omitempty` birakilan
 * hasExchange/calculationRate/totalDiscountAmount/allowanceTotalAmount/
 * percent/taxUnitPrice alanlari eksik gonderilince API 500 donuyor.
 */
interface RequestPayload
{
    /** @return array<string, mixed> */
    public function toArray(): array;
}
