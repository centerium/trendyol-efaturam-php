<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Fatura satiri.
 *
 * PARA ALANLARININ TAMAMI KURUS (int) — Support\Money::toKurus() ile cevirin.
 *
 * ZORUNLU anahtarlar (sifir degeri acikca gonderilir, omitempty YOK):
 * unitCode, quantity, totalAmount, taxAmount, taxableAmount, taxPercent,
 * itemName, unitPriceAmount, totalDiscountAmount.
 *
 * DIKKAT: `totalTax` doldurulmali; canli hesapta eksak birakildiginda
 * production 500 donmisti (fatura duzeyiyle tutarli olmali).
 */
final class InvoiceLine implements RequestPayload
{
    /**
     * @param TaxSummary|null $totalTax Satir vergi ozeti — DOLDURULMASI GEREKIR
     * @param array<string, mixed>|null $withholdingTax Tevkifatli satislar icin
     * @param array<string, mixed>|null $exportInfo IHRACAT senaryosu
     * @param array<string, mixed>|null $exportRegisteredAdditionalInfo IHRACKAYITLI
     * @param array<string, mixed>|null $technologySupportInfo TEKNOLOJIDESTEK
     * @param array<string, mixed>|null $medicalInvoiceInfo ILAC_TIBBICIHAZ
     * @param array<string, mixed>|null $marketplaceSaleTypeInvoiceInfo HKS*
     */
    public function __construct(
        public readonly string $unitCode = 'C62',
        public readonly float $quantity = 0.0,
        /** Satir toplami, KDV hariç (kurus). */
        public readonly int $totalAmount = 0,
        /** Satir KDV tutari (kurus). */
        public readonly int $taxAmount = 0,
        /** Matrah (kurus). */
        public readonly int $taxableAmount = 0,
        public readonly float $taxPercent = 0.0,
        public readonly string $itemName = '',
        /** Birim fiyat (kurus). */
        public readonly int $unitPriceAmount = 0,
        /** Vazgecilen (indirim) tutar (kurus) — ZORUNLU anahtar. */
        public readonly int $totalDiscountAmount = 0,
        public readonly ?string $taxName = null,
        public readonly ?string $taxCode = null,
        public readonly ?TaxSummary $totalTax = null,
        public readonly ?array $withholdingTax = null,
        public readonly ?array $exportInfo = null,
        public readonly ?string $originCode = null,
        public readonly ?array $exportRegisteredAdditionalInfo = null,
        public readonly ?array $technologySupportInfo = null,
        public readonly ?array $medicalInvoiceInfo = null,
        public readonly ?array $marketplaceSaleTypeInvoiceInfo = null,
        public readonly ?string $microExportRequiredCustomsId = null,
        public readonly ?string $chargeUnitSerialNo = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [
            // ZORUNLU anahtarlar (sifir degeri acikca gonderilir):
            'unitCode' => $this->unitCode,
            'quantity' => $this->quantity,
            'totalAmount' => $this->totalAmount,
            'taxAmount' => $this->taxAmount,
            'taxableAmount' => $this->taxableAmount,
            'taxPercent' => $this->taxPercent,
            'itemName' => $this->itemName,
            'unitPriceAmount' => $this->unitPriceAmount,
            'totalDiscountAmount' => $this->totalDiscountAmount,
        ];
        if ($this->taxName !== null && $this->taxName !== '') {
            $out['taxName'] = $this->taxName;
        }
        if ($this->taxCode !== null && $this->taxCode !== '') {
            $out['taxCode'] = $this->taxCode;
        }
        if ($this->totalTax !== null) {
            $out['totalTax'] = $this->totalTax->toArray();
        }
        foreach ([
            'withholdingTax' => $this->withholdingTax,
            'exportInfo' => $this->exportInfo,
            'exportRegisteredAdditionalInfo' => $this->exportRegisteredAdditionalInfo,
            'technologySupportInfo' => $this->technologySupportInfo,
            'medicalInvoiceInfo' => $this->medicalInvoiceInfo,
            'marketplaceSaleTypeInvoiceInfo' => $this->marketplaceSaleTypeInvoiceInfo,
        ] as $key => $value) {
            if ($value !== null && $value !== []) {
                $out[$key] = $value;
            }
        }
        foreach ([
            'originCode' => $this->originCode,
            'microExportRequiredCustomsId' => $this->microExportRequiredCustomsId,
            'chargeUnitSerialNo' => $this->chargeUnitSerialNo,
        ] as $key => $value) {
            if ($value !== null && $value !== '') {
                $out[$key] = $value;
            }
        }
        return $out;
    }
}
