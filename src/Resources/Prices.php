<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Prices extends Resource
{
    /**
     * Filtros: `limit`, `page`, `product_id`, `meter_id`, `active`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/prices', $params);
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
    public function retrieve(string $priceId): array
    {
        return $this->record($this->http->get('/v1/prices/'.$this->id($priceId)));
    }

    /**
     * Obrigatórios: `product_id`, `pricing_model`.
     * Opcionais: `nickname`, `currency`, `unit_amount`, `unit_name`, `billing_interval`, `interval_count`,
     * `billing_mode`, `billing_timing`, `meter_id`, `package_size`, `tier_mode`, `package_amount`,
     * `package_round`, `included_quantity`, `overage_amount`, `tiers`, `active`,
     * `metadata`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/prices', $params, $options));
    }

    /**
     * Campos: `product_id`, `nickname`, `pricing_model`, `currency`, `unit_amount`, `unit_name`,
     * `billing_interval`, `interval_count`, `billing_mode`, `billing_timing`, `meter_id`, `package_size`,
     * `tier_mode`, `package_amount`, `package_round`, `included_quantity`, `overage_amount`, `tiers`,
     * `active`, `metadata`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $priceId, array $params): array
    {
        return $this->record($this->http->patch('/v1/prices/'.$this->id($priceId), $params));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $priceId): array
    {
        return $this->record($this->http->delete('/v1/prices/'.$this->id($priceId)));
    }
}
