<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

use Centerium\TrendyolEfaturam\Enums\GibStatus;
use Centerium\TrendyolEfaturam\Enums\Status;

/**
 * getEArchiveStatus / getOutgoingEInvoiceStatus yaniti.
 */
final class InvoiceStatus
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly ?Status $status = null,
        public readonly ?GibStatus $gibStatus = null,
        public readonly ?int $gibStatusCode = null,
        public readonly string $invoiceUuid = '',
        public readonly array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            // `status` bazen string ("20") bazen int doner — ikisini de kabul eder.
            status: Status::fromMixed($data['status'] ?? null),
            gibStatus: isset($data['gibStatus']) ? GibStatus::tryFrom((string) $data['gibStatus']) : null,
            gibStatusCode: isset($data['gibStatusCode']) ? (int) $data['gibStatusCode'] : null,
            invoiceUuid: (string) ($data['invoiceUuid'] ?? ''),
            raw: $data,
        );
    }
}
