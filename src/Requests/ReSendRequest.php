<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Giden e-Fatura yeniden gonderme (POST /api/invoice/documents/outgoing-einvoice/resend).
 *
 * newTargetAlias: GIB'in yanlis alias nedeniyle reddettigi faturalarda alici
 * etiketini (PK) duzeltmek icin kullanilir.
 */
final class ReSendRequest implements RequestPayload
{
    public function __construct(
        public readonly string $invoiceUuid,
        public readonly ?string $newTargetAlias = null,
        public readonly ?int $companyId = null,
    ) {
    }

    public function toArray(): array
    {
        $out = ['invoiceUuid' => $this->invoiceUuid];
        if ($this->newTargetAlias !== null && $this->newTargetAlias !== '') {
            $out['newTargetAlias'] = $this->newTargetAlias;
        }
        if ($this->companyId !== null) {
            $out['companyId'] = $this->companyId;
        }
        return $out;
    }
}
