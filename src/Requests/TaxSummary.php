<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Vergi ozeti — fatura duzeyi `totalTax` ve satir duzeyi
 * `invoiceLines[].totalTax` ayni sekl paylasir.
 *
 * DIKKAT: satir duzeyinde `totalTax` DOLDURULMALI; canli hesapta nil/eksak
 * birakildiginda production 500 donmisti. Fatura duzeyiyle tutarli kurun —
 * bunun icin Support/TaxSummaryBuilder kullanin.
 */
final class TaxSummary implements RequestPayload
{
    /** @param SubTotalTax[] $subTotalTaxes */
    public function __construct(
        /** Toplam vergi (kurus) — her zaman gonderilir. */
        public readonly int $totalTaxAmount = 0,
        public readonly array $subTotalTaxes = [],
    ) {
    }

    public function toArray(): array
    {
        $out = ['totalTaxAmount' => $this->totalTaxAmount];
        if ($this->subTotalTaxes !== []) {
            $out['subTotalTaxes'] = array_map(
                static fn (SubTotalTax $t): array => $t->toArray(),
                $this->subTotalTaxes,
            );
        }
        return $out;
    }
}
