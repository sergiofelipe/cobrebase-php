<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class CheckoutSessions extends Resource
{
    /**
     * Filtros: `limit`, `page`, `status`, `customer_id`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/checkout-sessions', $params);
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
    public function retrieve(string $sessionId): array
    {
        return $this->record($this->http->get('/v1/checkout-sessions/'.$this->id($sessionId)));
    }

    /**
     * Campos: `mode`, `line_items`, `checkout_page_id`, `customer_id`, `success_url`,
     * `cancel_url`, `trial_period_days`, `payment_method_collection`, `payment_method_types`,
     * `installments_enabled`, `max_installments`, `pass_installment_interest`,
     * `installment_interest_percent`, `coupon`, `metadata`, `expires_in_hours`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/checkout-sessions', $params, $options));
    }

    /**
     * Encerra o link antes do prazo.
     *
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function expire(string $sessionId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/checkout-sessions/'.$this->id($sessionId).'/expire', [], $options));
    }
}
