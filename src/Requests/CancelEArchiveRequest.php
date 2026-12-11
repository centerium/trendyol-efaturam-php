<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * e-Arşiv fatura iptal istegi (POST /api/invoice/documents/earchive/cancel).
 */
final class CancelEArchiveRequest implements RequestPayload
{
    public function __construct(
        public readonly string $invoiceUuid,
        public readonly int $companyId,
    ) {
    }

    public function toArray(): array
    {
        return [
            'invoiceUuid' => $this->invoiceUuid,
            'companyId' => $this->companyId,
        ];
    }
}
