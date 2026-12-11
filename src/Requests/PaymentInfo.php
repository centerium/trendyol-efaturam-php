<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

use Centerium\TrendyolEfaturam\Enums\PaymentMeans;

/**
 * Ödeme bilgileri (paymentInfo).
 *
 * e-Arşiv internet satislarinda 2024-07-01 itibariyla `purchaseUrl` ve ödeme
 * alanlari ZORUNLU.
 */
final class PaymentInfo implements RequestPayload
{
    public function __construct(
        public readonly ?string $purchaseUrl = null,
        public readonly ?string $paymentAgentName = null,
        public readonly ?string $paymentType = null,
        public readonly ?string $paymentDate = null,
        public readonly ?string $paymentDueDate = null,
        public readonly ?PaymentMeans $paymentMeans = null,
        public readonly ?string $instructionNote = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [];
        foreach ([
            'purchaseUrl' => $this->purchaseUrl,
            'paymentAgentName' => $this->paymentAgentName,
            'paymentType' => $this->paymentType,
            'paymentDate' => $this->paymentDate,
            'paymentDueDate' => $this->paymentDueDate,
            'instructionNote' => $this->instructionNote,
        ] as $key => $value) {
            if ($value !== null && $value !== '') {
                $out[$key] = $value;
            }
        }
        if ($this->paymentMeans !== null) {
            $out['paymentMeans'] = $this->paymentMeans->value;
        }
        return $out;
    }
}
