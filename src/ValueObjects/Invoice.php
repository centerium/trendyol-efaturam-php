<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

use Centerium\TrendyolEfaturam\Enums\ExternalCancellationType;
use Centerium\TrendyolEfaturam\Enums\GibStatus;
use Centerium\TrendyolEfaturam\Enums\InvoiceType;
use Centerium\TrendyolEfaturam\Enums\InvoiceTypeCode;
use Centerium\TrendyolEfaturam\Enums\ResponseType;
use Centerium\TrendyolEfaturam\Enums\Source;
use Centerium\TrendyolEfaturam\Enums\Status;

/**
 * createEArchive / createOutgoingEInvoice yaniti ve gelen e-Fatura arama sonucu.
 *
 * Tarih alanlari DÜZ STRING (API ISO date ve RFC3339 karistiriyor).
 * Para alanlari KURUS (int).
 */
final class Invoice
{
    /** @param array<string, mixed> $raw Ham yanit (bilinmeyen alanlar kaybolmaz). */
    public function __construct(
        public readonly int $id = 0,
        public readonly bool $autoInvoiceId = true,
        public readonly string $currency = '',
        public readonly string $localReferenceId = '',
        public readonly ?int $gibStatusCode = null,
        public readonly string $invoiceUuid = '',
        public readonly string $invoiceId = '',
        public readonly string $prefix = '',
        public readonly int $year = 0,
        public readonly int $rank = 0,
        public readonly int $userId = 0,
        public readonly ?Source $source = null,
        public readonly ?Status $status = null,
        public readonly ?GibStatus $gibStatus = null,
        public readonly int $taxExcludedPrice = 0,
        public readonly int $taxAmount = 0,
        public readonly int $discountAmount = 0,
        public readonly ?int $price = null,
        public readonly ?int $payableAmount = null,
        public readonly ?int $taxInclusiveAmount = null,
        public readonly string $receiverName = '',
        public readonly string $receiverSurname = '',
        public readonly string $receiverTitle = '',
        public readonly string $receiverTaxId = '',
        public readonly ?InvoiceType $scenario = null,
        public readonly ?InvoiceTypeCode $invoiceTypeCode = null,
        public readonly string $xsltCode = '',
        public readonly ?ExternalCancellationType $externalCancellationType = null,
        public readonly string $issuedAt = '',
        public readonly string $createdAt = '',
        public readonly string $lastUpdatedAt = '',
        public readonly string $envelopeId = '',
        public readonly string $targetAlias = '',
        public readonly string $replyNote = '',
        public readonly ?int $replyGibStatusCode = null,
        public readonly ?ResponseType $replyType = null,
        public readonly string $gtbRefNo = '',
        public readonly array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) ($data['id'] ?? 0),
            autoInvoiceId: (bool) ($data['autoInvoiceId'] ?? true),
            currency: (string) ($data['currency'] ?? ''),
            localReferenceId: (string) ($data['localReferenceId'] ?? ''),
            gibStatusCode: isset($data['gibStatusCode']) ? (int) $data['gibStatusCode'] : null,
            invoiceUuid: (string) ($data['invoiceUuid'] ?? ''),
            invoiceId: (string) ($data['invoiceId'] ?? ''),
            prefix: (string) ($data['prefix'] ?? ''),
            year: (int) ($data['year'] ?? 0),
            rank: (int) ($data['rank'] ?? 0),
            userId: (int) ($data['userId'] ?? 0),
            source: isset($data['source']) ? Source::tryFrom((string) $data['source']) : null,
            status: Status::fromMixed($data['status'] ?? null),
            gibStatus: isset($data['gibStatus']) ? GibStatus::tryFrom((string) $data['gibStatus']) : null,
            taxExcludedPrice: (int) ($data['taxExcludedPrice'] ?? 0),
            taxAmount: (int) ($data['taxAmount'] ?? 0),
            discountAmount: (int) ($data['discountAmount'] ?? 0),
            price: isset($data['price']) ? (int) $data['price'] : null,
            payableAmount: isset($data['payableAmount']) ? (int) $data['payableAmount'] : null,
            taxInclusiveAmount: isset($data['taxInclusiveAmount']) ? (int) $data['taxInclusiveAmount'] : null,
            receiverName: (string) ($data['receiverName'] ?? ''),
            receiverSurname: (string) ($data['receiverSurname'] ?? ''),
            receiverTitle: (string) ($data['receiverTitle'] ?? ''),
            receiverTaxId: (string) ($data['receiverTaxId'] ?? ''),
            scenario: isset($data['scenario']) ? InvoiceType::tryFrom((string) $data['scenario']) : null,
            invoiceTypeCode: isset($data['invoiceTypeCode']) ? InvoiceTypeCode::tryFrom((string) $data['invoiceTypeCode']) : null,
            xsltCode: (string) ($data['xsltCode'] ?? ''),
            externalCancellationType: isset($data['externalCancellationType'])
                ? ExternalCancellationType::tryFrom((string) $data['externalCancellationType'])
                : null,
            issuedAt: (string) ($data['issuedAt'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            lastUpdatedAt: (string) ($data['lastUpdatedAt'] ?? ''),
            envelopeId: (string) ($data['envelopeId'] ?? ''),
            targetAlias: (string) ($data['targetAlias'] ?? ''),
            replyNote: (string) ($data['replyNote'] ?? ''),
            replyGibStatusCode: isset($data['replyGibStatusCode']) ? (int) $data['replyGibStatusCode'] : null,
            replyType: isset($data['replyType']) ? ResponseType::tryFrom((string) $data['replyType']) : null,
            gtbRefNo: (string) ($data['gtbRefNo'] ?? ''),
            raw: $data,
        );
    }
}
