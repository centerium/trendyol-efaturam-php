<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

use Centerium\TrendyolEfaturam\Enums\ResponseType;

/**
 * getSentReply yaniti — gönderdiğiniz ticari e-Faturaya alıcının verdiği yanıt.
 */
final class SentReply
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly string $uuid = '',
        public readonly ?int $gibStatus = null,
        public readonly string $envelopeId = '',
        public readonly string $invoiceUuid = '',
        public readonly string $issuedAt = '',
        public readonly string $receiverTaxId = '',
        public readonly string $note = '',
        public readonly ?ResponseType $responseType = null,
        public readonly ?int $replyStatus = null,
        public readonly array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            uuid: (string) ($data['uuid'] ?? ''),
            gibStatus: isset($data['gibStatus']) ? (int) $data['gibStatus'] : null,
            envelopeId: (string) ($data['envelopeId'] ?? ''),
            invoiceUuid: (string) ($data['invoiceUuid'] ?? ''),
            issuedAt: (string) ($data['issuedAt'] ?? ''),
            receiverTaxId: (string) ($data['receiverTaxId'] ?? ''),
            note: (string) ($data['note'] ?? ''),
            responseType: isset($data['responseType']) ? ResponseType::tryFrom((string) $data['responseType']) : null,
            replyStatus: isset($data['replyStatus']) ? (int) $data['replyStatus'] : null,
            raw: $data,
        );
    }
}
