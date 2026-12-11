<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

/**
 * Arama uçlarinin jenerik sayfalı yaniti.
 *
 * @template T
 */
final class SearchResponse
{
    /**
     * @param array<int, T> $content
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly int $pageSize = 0,
        public readonly int $currentPage = 0,
        public readonly int $totalPageCount = 0,
        public readonly int $totalCount = 0,
        public readonly array $content = [],
        public readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @param callable(array<string, mixed>): T $itemMapper
     * @return self<T>
     */
    public static function fromArray(array $data, callable $itemMapper): self
    {
        $content = [];
        foreach ((array) ($data['content'] ?? []) as $item) {
            if (is_array($item)) {
                $content[] = $itemMapper($item);
            }
        }

        return new self(
            pageSize: (int) ($data['pageSize'] ?? 0),
            currentPage: (int) ($data['currentPage'] ?? 0),
            totalPageCount: (int) ($data['totalPageCount'] ?? 0),
            totalCount: (int) ($data['totalCount'] ?? 0),
            content: $content,
            raw: $data,
        );
    }
}
