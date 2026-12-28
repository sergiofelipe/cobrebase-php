<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Products extends Resource
{
    /**
     * Filtros: `limit`, `page`, `active`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/products', $params);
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
    public function retrieve(string $productId): array
    {
        return $this->record($this->http->get('/v1/products/'.$this->id($productId)));
    }

    /**
     * Obrigatórios: `name`.
     * Opcionais: `description`, `active`, `metadata`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/products', $params, $options));
    }

    /**
     * Campos: `name`, `description`, `active`, `metadata`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $productId, array $params): array
    {
        return $this->record($this->http->patch('/v1/products/'.$this->id($productId), $params));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $productId): array
    {
        return $this->record($this->http->delete('/v1/products/'.$this->id($productId)));
    }
}
