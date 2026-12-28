<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Customers extends Resource
{
    /**
     * Filtros: `limit`, `page`, `email`, `document`, `test_clock`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/customers', $params);
    }

    /**
     * Percorre todas as páginas.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, array<string, mixed>>
     */
    public function all(array $params = []): \Generator
    {
        yield from $this->list($params)->autoPagingIterator();
    }

    /**
     * @return array<string, mixed>
     */
    public function retrieve(string $customerId): array
    {
        return $this->record($this->http->get('/v1/customers/'.$this->id($customerId)));
    }

    /**
     * Obrigatórios: `name`.
     * Opcionais: `email`, `document`, `phone`, `metadata`, `test_clock`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/customers', $params, $options));
    }

    /**
     * Campos: `name`, `email`, `document`, `phone`, `metadata`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $customerId, array $params): array
    {
        return $this->record($this->http->patch('/v1/customers/'.$this->id($customerId), $params));
    }

    /**
     * Lançamentos de crédito do cliente.
     * Filtros: `limit`, `page`, `type`, `invoice_id`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function listCredits(string $customerId, array $params = []): Page
    {
        return $this->page('/v1/customers/'.$this->id($customerId).'/credits', $params);
    }

    /**
     * Percorre todas as páginas.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, array<string, mixed>>
     */
    public function allCredits(string $customerId, array $params = []): \Generator
    {
        yield from $this->listCredits($customerId, $params)->autoPagingIterator();
    }

    /**
     * Lança crédito. A resposta traz o saldo atual em `balance`.
     * Obrigatórios: `type`, `amount`, `reason`.
     * Opcionais: `actor`, `invoice_id`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function createCredit(string $customerId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/customers/'.$this->id($customerId).'/credits', $params, $options));
    }
}
