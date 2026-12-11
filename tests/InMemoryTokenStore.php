<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\ValueObjects\AccessToken;

/**
 * In-memory TokenStore — sifreleme/DB yok, sozlesme davranisi test edilir.
 */
final class InMemoryTokenStore implements \Centerium\TrendyolEfaturam\Contracts\TokenStore
{
    /** @var array<int, AccessToken> */
    public array $rows = [];

    public int $saveCount = 0;

    public int $deleteCount = 0;

    public function find(int $configId): ?AccessToken
    {
        return $this->rows[$configId] ?? null;
    }

    public function save(int $configId, AccessToken $token): void
    {
        $this->saveCount++;
        $this->rows[$configId] = $token;
    }

    public function delete(int $configId): void
    {
        $this->deleteCount++;
        unset($this->rows[$configId]);
    }
}
