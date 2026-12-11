<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

use Centerium\TrendyolEfaturam\Enums\ResponseType;

/**
 * getReceivedReply yaniti — gelen ticari e-Faturaya sizin verdiğiniz yanıt.
 */
final class ReceivedReply
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly string $uuid = '',
        public readonly string $envelopeId = '',
        public readonly string $invoiceUuid = '',
        public readonly string $issuedAt = '',
        public readonly string $senderTaxId = '',
        public readonly string $note = '',
        public readonly ?ResponseType $responseType = null,
        public readonly array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            uuid: (string) ($data['uuid'] ?? ''),
            envelopeId: (string) ($data['envelopeId'] ?? ''),
            invoiceUuid: (string) ($data['invoiceUuid'] ?? ''),
            issuedAt: (string) ($data['issuedAt'] ?? ''),
            senderTaxId: (string) ($data['senderTaxId'] ?? ''),
            note: (string) ($data['note'] ?? ''),
            responseType: isset($data['responseType']) ? ResponseType::tryFrom((string) $data['responseType']) : null,
            raw: $data,
        );
    }
}
