<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

use Centerium\TrendyolEfaturam\Enums\AliasType;

/**
 * getTaxPayersByTaxId sonucundaki tek mükellef kaydı (GİB kayıtlı PK/alias).
 */
final class Taxpayer
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly string $taxId = '',
        public readonly string $alias = '',
        public readonly string $title = '',
        public readonly string $gibUserType = '',
        public readonly string $sourceFile = '',
        public readonly string $createdAt = '',
        public readonly string $deletedAt = '',
        public readonly string $aliasCreationTime = '',
        public readonly string $firstCreationTime = '',
        public readonly string $postBoxType = '',
        public readonly ?AliasType $aliasType = null,
        public readonly array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            taxId: (string) ($data['taxId'] ?? ''),
            alias: (string) ($data['alias'] ?? ''),
            title: (string) ($data['title'] ?? ''),
            gibUserType: (string) ($data['gibUserType'] ?? ''),
            sourceFile: (string) ($data['sourceFile'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            deletedAt: (string) ($data['deletedAt'] ?? ''),
            aliasCreationTime: (string) ($data['aliasCreationTime'] ?? ''),
            firstCreationTime: (string) ($data['firstCreationTime'] ?? ''),
            postBoxType: (string) ($data['postBoxType'] ?? ''),
            aliasType: isset($data['aliasType']) ? AliasType::tryFrom((string) $data['aliasType']) : null,
            raw: $data,
        );
    }

    /** e-Fatura mükellefi mi (VKN kaydı ve silinmemiş)? */
    public function isActive(): bool
    {
        return $this->deletedAt === '';
    }
}
