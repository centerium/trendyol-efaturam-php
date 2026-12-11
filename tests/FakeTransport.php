<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\Contracts\Transport;
use Centerium\TrendyolEfaturam\ValueObjects\HttpResponse;

/**
 * Test transport'u — canli API'ye istek ATMAZ, kuyruga konan yanitlari doner.
 */
final class FakeTransport implements Transport
{
    /** @var array<int, HttpResponse|\Closure> */
    public array $queue = [];

    /** @var array<int, array{method: string, url: string, headers: array<string,string>, body: ?string}> */
    public array $requests = [];

    /** @param array<string, string> $headers */
    public function queueJson(int $status, mixed $body = null, array $headers = [], string $raw = ''): void
    {
        $this->queue[] = new HttpResponse(
            $status,
            $raw !== '' ? $raw : (string) json_encode($body, JSON_UNESCAPED_UNICODE),
            $headers,
        );
    }

    /** @param array<string, string> $headers */
    public function queueText(int $status, string $body, array $headers = []): void
    {
        $this->queue[] = new HttpResponse($status, $body, $headers);
    }

    public function queue(HttpResponse $response): void
    {
        $this->queue[] = $response;
    }

    public function request(string $method, string $url, array $headers = [], ?string $body = null): HttpResponse
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

        $next = array_shift($this->queue);

        if ($next instanceof \Closure) {
            return $next($method, $url, $headers, $body);
        }
        if ($next === null) {
            throw new \RuntimeException('FakeTransport: kuyruk boş — beklenmeyen istek: ' . $method . ' ' . $url);
        }
        return $next;
    }

    public function requestCount(?string $urlContains = null): int
    {
        if ($urlContains === null) {
            return count($this->requests);
        }
        $count = 0;
        foreach ($this->requests as $req) {
            if (str_contains($req['url'], $urlContains)) {
                $count++;
            }
        }
        return $count;
    }

    /** @return array{method: string, url: string, headers: array<string,string>, body: ?string} */
    public function requestAt(int $index): array
    {
        if (!isset($this->requests[$index])) {
            throw new \RuntimeException(sprintf('FakeTransport: %d. istek yok.', $index));
        }
        return $this->requests[$index];
    }

    /**
     * Son JSON govdeyi assoc dizi olarak donerur.
     *
     * @return array<string, mixed>
     */
    public function jsonBodyAt(int $index): array
    {
        $body = $this->requestAt($index)['body'];
        self::assertNotNull($body, 'govde null');
        $decoded = json_decode((string) $body, true);
        self::assertIsArray($decoded, 'govde JSON degil: ' . (string) $body);
        return $decoded;
    }

    private static function assertNotNull(mixed $v, string $msg): void
    {
        if ($v === null) {
            throw new \RuntimeException('Beklenen govde yok: ' . $msg);
        }
    }

    private static function assertIsArray(mixed $v, string $msg): void
    {
        if (!is_array($v)) {
            throw new \RuntimeException($msg);
        }
    }
}
