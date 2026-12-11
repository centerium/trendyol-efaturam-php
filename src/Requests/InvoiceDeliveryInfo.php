<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Fatura duzeyi teslimat bilgisi (deliveryInfo) — internet satisi e-Arşiv
 * faturalarinda `paymentInfo.purchaseUrl` doluysa 2024-07-01'den beri ZORUNLU
 * olan kargo firmasi (carrier) bilgisi.
 */
final class InvoiceDeliveryInfo implements RequestPayload
{
    public function __construct(
        public readonly ?string $carrierTaxId = null,
        public readonly ?string $carrierName = null,
        public readonly ?string $carrierSurname = null,
        /** Düz string tarih (API ISO date ve RFC3339 karistiriyor). */
        public readonly ?string $sentAt = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [];
        foreach ([
            'carrierTaxId' => $this->carrierTaxId,
            'carrierName' => $this->carrierName,
            'carrierSurname' => $this->carrierSurname,
            'sentAt' => $this->sentAt,
        ] as $key => $value) {
            if ($value !== null && $value !== '') {
                $out[$key] = $value;
            }
        }
        return $out;
    }
}
