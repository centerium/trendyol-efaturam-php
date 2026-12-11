<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

use Centerium\TrendyolEfaturam\Enums\InvoiceType;
use Centerium\TrendyolEfaturam\Enums\InvoiceTypeCode;

/**
 * Fatura kimlik bilgileri (invoiceInfo).
 */
final class InvoiceInfo implements RequestPayload
{
    public function __construct(
        public readonly ?InvoiceType $invoiceType = null,
        public readonly ?InvoiceTypeCode $invoiceTypeCode = null,
        /**
         * `CreateInvoiceRequest::$autoInvoiceId = false` ise DOLDURULMALI:
         * 16 karakterlik seri no, ör. "ABC2024000000001".
         */
        public readonly ?string $invoiceId = null,
        public readonly ?string $invoiceUuid = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [];
        if ($this->invoiceType !== null) {
            $out['invoiceType'] = $this->invoiceType->value;
        }
        if ($this->invoiceTypeCode !== null) {
            $out['invoiceTypeCode'] = $this->invoiceTypeCode->value;
        }
        if ($this->invoiceId !== null && $this->invoiceId !== '') {
            $out['invoiceId'] = $this->invoiceId;
        }
        if ($this->invoiceUuid !== null && $this->invoiceUuid !== '') {
            $out['invoiceUuid'] = $this->invoiceUuid;
        }
        return $out;
    }
}
