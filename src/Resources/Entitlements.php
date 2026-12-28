<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Entitlements extends Resource
{
    /**
     * Filtros: `product_id`, `price_id`, `feature_id`, `limit`, `page`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/entitlements', $params);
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
     * Obrigatórios: `feature_id`.
     * Opcionais: `product_id`, `price_id`, `value`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/entitlements', $params, $options));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $entitlementId): array
    {
        return $this->record($this->http->delete('/v1/entitlements/'.$this->id($entitlementId)));
    }

    /**
     * O que o cliente tem liberado agora.
     *
     * @return array<string, mixed>
     */
    public function forCustomer(string $customerId): array
    {
        return $this->record($this->http->get('/v1/customers/'.$this->id($customerId).'/entitlements'));
    }

    /**
     * O que a assinatura libera agora.
     *
     * @return array<string, mixed>
     */
    public function forSubscription(string $subscriptionId): array
    {
        return $this->record($this->http->get('/v1/subscriptions/'.$this->id($subscriptionId).'/entitlements'));
    }
}
