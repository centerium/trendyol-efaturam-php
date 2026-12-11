<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Contracts;

/**
 * Karsilikli disari kilidi (signIn/refresh icin kritik).
 *
 * Swoole altinda paralel signIn ayni hesap icin gereksiz yuk olusturur ve
 * token yarisi yaratir; bu arayuz o yarisi engeller (Parasut RefreshLock deseni).
 */
interface TokenLock
{
    /**
     * Kilidi alirsa $fn'yi calistirir ve sonucu donerur.
     * Kilidi ALAMAZSA $fn'yi calistirmaz ve null donerur (cagiran tekrar dener).
     *
     * @template T
     * @param callable(): T $fn
     * @return T|null
     */
    public function runExclusive(string $key, int $ttlSeconds, callable $fn): mixed;
}
