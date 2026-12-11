<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

/**
 * Her zaman kilidi alan sahte TokenLock (kilit davranisi icin InMemoryLockOff).
 */
final class InMemoryTokenLock implements \Centerium\TrendyolEfaturam\Contracts\TokenLock
{
    public int $acquireAttempts = 0;

    public bool $acquire = true;

    public function runExclusive(string $key, int $ttlSeconds, callable $fn): mixed
    {
        $this->acquireAttempts++;
        if (!$this->acquire) {
            return null;
        }
        return $fn();
    }
}
