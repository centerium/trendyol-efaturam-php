<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Arama uçlari icin sayfalama (pagination).
 */
final class Pagination implements RequestPayload
{
    /** @param string[] $sort ör. ["createdAt,desc"] */
    public function __construct(
        public readonly int $page = 0,
        public readonly int $size = 20,
        public readonly array $sort = [],
    ) {
    }

    public function toArray(): array
    {
        $out = ['page' => $this->page, 'size' => $this->size];
        if ($this->sort !== []) {
            $out['sort'] = $this->sort;
        }
        return $out;
    }
}
