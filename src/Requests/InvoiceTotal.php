<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Fatura geneli toplamlar (invoiceTotal).
 *
 * allowanceTotalAmount BILEREK her zaman gonderilir (omitempty yok) —
 * CurrencyInfo sinifindaki production 500 ayisi burasi icin de gecerli.
 */
final class InvoiceTotal implements RequestPayload
{
    public function __construct(
        /** Satirlar toplami, KDV hariç (kurus). */
        public readonly int $lineExtensionAmount = 0,
        /** KDV hariç genel toplam (kurus). */
        public readonly int $taxExclusiveAmount = 0,
        /** KDV dahil genel toplam (kurus). */
        public readonly int $taxInclusiveAmount = 0,
        /** Ödenecek tutar (kurus). */
        public readonly int $payableAmount = 0,
        /** Vazgecilen toplam (kurus) — ZORUNLU anahtar. */
        public readonly int $allowanceTotalAmount = 0,
    ) {
    }

    public function toArray(): array
    {
        return [
            'lineExtensionAmount' => $this->lineExtensionAmount,
            'taxExclusiveAmount' => $this->taxExclusiveAmount,
            'taxInclusiveAmount' => $this->taxInclusiveAmount,
            'payableAmount' => $this->payableAmount,
            // ZORUNLU anahtar (sifir degeri acikca gonderilir):
            'allowanceTotalAmount' => $this->allowanceTotalAmount,
        ];
    }
}
