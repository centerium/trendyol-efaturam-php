<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

/**
 * Trendyol E-Faturam HTTP yaniti (ham).
 *
 * Dikiş kurali: cekirdek PSR-7/PSR-18 nesnesi GORMEZ; transport bu duz
 * value object'i dondurur. Boylece Guzzle/Hyperf bagimliligi adapterda kalir.
 */
final class HttpResponse
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly int $status,
        public readonly string $body = '',
        public readonly array $headers = [],
    ) {
    }

    /** Header adi case-insensitive aranir (HTTP spec). */
    public function header(string $name): ?string
    {
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }
        return null;
    }

    /** Govde JSON mu? (bos govde → null) */
    public function json(): mixed
    {
        if (trim($this->body) === '') {
            return null;
        }
        return json_decode($this->body, true);
    }
}
