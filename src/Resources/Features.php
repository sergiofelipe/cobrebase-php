<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Features extends Resource
{
    /**
     * Filtros: `limit`, `page`, `code`, `active`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/features', $params);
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
    public function retrieve(string $featureId): array
    {
        return $this->record($this->http->get('/v1/features/'.$this->id($featureId)));
    }

    /**
     * Obrigatórios: `code`, `name`.
     * Opcionais: `description`, `active`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/features', $params, $options));
    }

    /**
     * Campos: `code`, `name`, `description`, `active`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $featureId, array $params): array
    {
        return $this->record($this->http->patch('/v1/features/'.$this->id($featureId), $params));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $featureId): array
    {
        return $this->record($this->http->delete('/v1/features/'.$this->id($featureId)));
    }
}
