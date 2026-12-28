<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class MeterEvents extends Resource
{
    /**
     * Filtros: `limit`, `page`, `customer_id`, `meter_id`, `event_id`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/meter-events', $params);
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
     * Registra uso. O mesmo `event_id` não soma duas vezes.
     * Obrigatórios: `event_id`, `customer_id`, `value`.
     * Opcionais: `meter_id`, `meter`, `timestamp`, `source`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/meter-events', $params, $options));
    }
}
