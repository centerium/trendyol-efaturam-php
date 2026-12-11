<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Exception;

use RuntimeException;

/**
 * API'den 4xx/5xx (veya ag hatasi: statusCode 0) donen her yanit.
 *
 * Hata ayiklamada kritik olan uc bilgi TASINIR: statusCode, ham govde,
 * method + path. Govde parse edilemese bile ham hali kaybolmaz.
 */
class ApiRequestFailed extends RuntimeException implements TrendyolEfaturamException
{
    /** @param array<string, string> $headers */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly string $rawBody,
        public readonly string $path,
        public readonly string $method,
        public readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    /** @param array<string, string> $headers */
    public static function fromResponse(
        int $status,
        string $rawBody,
        string $method,
        string $path,
        array $headers = [],
    ): self {        return new self(
            sprintf('trendyol-efaturam: %s %s: beklenmeyen durum %d: %s', $method, $path, $status, $rawBody),
            $status,
            $rawBody,
            $path,
            $method,
            $headers,
        );
    }
}
