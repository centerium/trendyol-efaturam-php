<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * TaxSummary icindeki tek vergi kirilim satiri.
 *
 * percent ve taxUnitPrice BILEREK her zaman gonderilir (omitempty yok) —
 * CurrencyInfo sinifindaki production 500 ayisi burasi icin de gecerli.
 */
final class SubTotalTax implements RequestPayload
{
    public function __construct(
        /** Matrah (kurus). */
        public readonly int $taxableAmount = 0,
        /** Vergi tutari (kurus). */
        public readonly int $taxAmount = 0,
        public readonly ?string $taxType = null,
        public readonly float $percent = 0.0,
        public readonly int $taxUnitPrice = 0,
        public readonly ?string $name = null,
        public readonly ?string $taxExemptionReason = null,
        public readonly ?int $taxExemptionReasonCode = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [
            'taxableAmount' => $this->taxableAmount,
            'taxAmount' => $this->taxAmount,
            // ZORUNLU anahtarlar (sifir bile olsa gonderilir):
            'percent' => $this->percent,
            'taxUnitPrice' => $this->taxUnitPrice,
        ];
        if ($this->taxType !== null && $this->taxType !== '') {
            $out['taxType'] = $this->taxType;
        }
        if ($this->name !== null && $this->name !== '') {
            $out['name'] = $this->name;
        }
        if ($this->taxExemptionReason !== null && $this->taxExemptionReason !== '') {
            $out['taxExemptionReason'] = $this->taxExemptionReason;
        }
        if ($this->taxExemptionReasonCode !== null) {
            $out['taxExemptionReasonCode'] = $this->taxExemptionReasonCode;
        }
        return $out;
    }
}
