<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

use Centerium\TrendyolEfaturam\Enums\RemainingCreditStatus;

/**
 * getRemainingCreditByCustomerId yaniti — kalan kontör.
 */
final class RemainingCredit
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly string $taxId = '',
        public readonly int $remainingCredit = 0,
        public readonly ?RemainingCreditStatus $remainingCreditStatus = null,
        public readonly array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            taxId: (string) ($data['taxId'] ?? ''),
            remainingCredit: (int) ($data['remainingCredit'] ?? 0),
            remainingCreditStatus: isset($data['remainingCreditStatus'])
                ? RemainingCreditStatus::tryFrom((string) $data['remainingCreditStatus'])
                : null,
            raw: $data,
        );
    }
}
