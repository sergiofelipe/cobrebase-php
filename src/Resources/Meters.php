<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Meters extends Resource
{
    /**
     * Filtros: `limit`, `page`, `code`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/meters', $params);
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
    public function retrieve(string $meterId): array
    {
        return $this->record($this->http->get('/v1/meters/'.$this->id($meterId)));
    }

    /**
     * Obrigatórios: `name`, `code`.
     * Opcionais: `unit`, `aggregation`, `reset`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/meters', $params, $options));
    }

    /**
     * Campos: `name`, `code`, `unit`, `aggregation`, `reset`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $meterId, array $params): array
    {
        return $this->record($this->http->patch('/v1/meters/'.$this->id($meterId), $params));
    }
}
