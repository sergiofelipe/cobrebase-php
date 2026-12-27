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
    protected function idempotency(array $params): array
    {
        $options = [];
        if (isset($params['idempotency_key'])) {
            $options['idempotency_key'] = $params['idempotency_key'];
        }
        if (isset($params['idempotencyKey'])) {
            $options['idempotencyKey'] = $params['idempotencyKey'];
        }

        return $options;
    }
}
