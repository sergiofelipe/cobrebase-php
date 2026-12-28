<?php

declare(strict_types=1);

namespace CobreBase;

abstract class Resource
{
    public function __construct(protected readonly HttpClient $http)
    {
    }

    protected function id(string $value): string
    {
        return rawurlencode($value);
    }

    /** @param array<string, mixed> $params */
    protected function page(string $path, array $params): Page
    {
        return Page::fromApi(
            $this->http->get($path, $params),
            fn (int $page): Page => $this->page($path, [...$params, 'page' => $page]),
        );
    }

    /** @return array<string, mixed> */
    protected function record(mixed $value): array
    {
        if (! is_array($value)) {
            throw new CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }

        return $value;
    }
}
