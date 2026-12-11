<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

/**
 * getApplicationStatusByTaxId yaniti.
 *
 * API, ApplicationDetail'i "object[]" olarak dokümante edip ozelliklerini
 * listelemedigi icin girdiler jenerik dizi olarak birakilir.
 */
final class ApplicationStatus
{
    /**
     * @param array<int, array<string, mixed>> $applicationDetail
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly array $applicationDetail = [],
        public readonly int $partnerCustomerId = 0,
        public readonly array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            applicationDetail: array_values((array) ($data['applicationDetail'] ?? [])),
            partnerCustomerId: (int) ($data['partnerCustomerId'] ?? 0),
            raw: $data,
        );
    }
}
