<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Contracts;

use Centerium\TrendyolEfaturam\ValueObjects\HttpResponse;

/**
 * Trendyol E-Faturam'a giden tek HTTP cikisi.
 *
 * CEKIRDEK DIKIS KURALI: Bu arayuz disindaki hicbir dosya Guzzle/Hyperf/Swoole
 * GORMEZ; coroutine uyumu adapterin isidir (backend: GuzzleTrendyolEfaturamTransport).
 */
interface Transport
{
    /**
     * @param string $method HTTP metodu (GET, POST, PUT, DELETE)
     * @param string $url    Tam URL (query dahil)
     * @param array<string, string> $headers
     * @param string|null $body Ham govde (JSON veya multipart)
     */
    public function request(string $method, string $url, array $headers = [], ?string $body = null): HttpResponse;
}
