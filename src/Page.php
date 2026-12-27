<?php

declare(strict_types=1);

namespace CobreBase;

final class Page
{
    /**
     * @param list<mixed> $data
     * @param array{first: ?string, last: ?string, prev: ?string, next: ?string} $links
     * @param array{current_page: int, from: ?int, last_page: int, path: string, per_page: int, to: ?int, total: int} $meta
     * @param \Closure(int): self|null $fetch
     */
    public function __construct(
        public readonly array $data,
        public readonly array $links,
        public readonly array $meta,
        private readonly ?\Closure $fetch = null,
    ) {
    }

    /**
     * @param callable(array<string, mixed>): mixed|null $map
     */
    public static function fromApi(mixed $body, \Closure $fetch, ?callable $map = null): self
    {
        if (! is_array($body)) {
            throw new CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }
        $data = [];
        foreach ($body['data'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $data[] = $map !== null ? $map($item) : $item;
        }
        $links = is_array($body['links'] ?? null) && ! array_is_list($body['links']) ? $body['links'] : [];
        $meta = is_array($body['meta'] ?? null) ? $body['meta'] : [];
        $current = (int) ($meta['current_page'] ?? 1);

        return new self(
            $data,
            [
                'first' => self::nullableString($links['first'] ?? null),
                'last' => self::nullableString($links['last'] ?? null),
                'prev' => self::nullableString($links['prev'] ?? null),
                'next' => self::nullableString($links['next'] ?? null),
            ],
            [
                'current_page' => $current,
                'from' => isset($meta['from']) ? (int) $meta['from'] : null,
                'last_page' => (int) ($meta['last_page'] ?? $current),
                'path' => (string) ($meta['path'] ?? ''),
                'per_page' => (int) ($meta['per_page'] ?? 0),
                'to' => isset($meta['to']) ? (int) $meta['to'] : null,
                'total' => (int) ($meta['total'] ?? 0),
            ],
            $fetch,
        );
    }

    public function autoPagingIterator(): \Generator
    {
        $page = $this;
        $guard = 0;
        while (true) {
            foreach ($page->data as $item) {
                yield $item;
            }
            if ($page->data === []) {
                return;
            }
            $current = (int) ($page->meta['current_page'] ?? 1);
            $last = (int) ($page->meta['last_page'] ?? $current);
            if ($current >= $last || $page->fetch === null) {
                return;
            }
            $guard++;
            if ($guard > 1000) {
                return;
            }
            $page = ($page->fetch)($current + 1);
        }
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
