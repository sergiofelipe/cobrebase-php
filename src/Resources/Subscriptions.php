<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Subscriptions extends Resource
{
    /**
     * Filtros: `limit`, `page`, `customer_id`, `status`, `price_id`, `coupon_id`, `created_after`,
     * `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/subscriptions', $params);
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
    public function retrieve(string $subscriptionId): array
    {
        return $this->record($this->http->get('/v1/subscriptions/'.$this->id($subscriptionId)));
    }

    /**
     * Obrigatórios: `customer_id`, `items`.
     * Opcionais: `trial_end`, `coupon_id`, `payment_method`, `payment_method_id`, `billing_anchor_day`,
     * `dunning_rule_id`, `late_fees`, `issue_days_before_due`, `metadata`, `split`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/subscriptions', $params, $options));
    }

    /**
     * Campos: `status`, `metadata`, `canceled_at`, `payment_method_id`, `payment_method`,
     * `cancel_at_period_end`, `cancel_reason`, `split`, `dunning_rule_id`, `coupon_id`, `late_fees`,
     * `issue_days_before_due`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $subscriptionId, array $params): array
    {
        return $this->record($this->http->patch('/v1/subscriptions/'.$this->id($subscriptionId), $params));
    }

    /**
     * Cancela agora. Para cancelar no fim do ciclo pago, use `update` com `cancel_at_period_end`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function cancel(string $subscriptionId, array $params = []): array
    {
        return $this->update($subscriptionId, [...$params, 'status' => 'canceled']);
    }

    /**
     * Campos: `trial_end`, `trial_period_days`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function extendTrial(string $subscriptionId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/subscriptions/'.$this->id($subscriptionId).'/trial', $params, $options));
    }

    /**
     * Emite a fatura do ciclo atual. Se ela já existe, devolve a mesma.
     *
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function issueInvoice(string $subscriptionId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/subscriptions/'.$this->id($subscriptionId).'/invoices', [], $options));
    }

    /**
     * Obrigatórios: `price_id`.
     * Opcionais: `quantity`, `proration`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function createItem(string $subscriptionId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/subscriptions/'.$this->id($subscriptionId).'/items', $params, $options));
    }

    /**
     * Muda quantidade ou plano. Com `effective: period_end`, a troca espera o fim do ciclo.
     * Campos: `price_id`, `quantity`, `proration`, `effective`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function updateItem(string $itemId, array $params): array
    {
        return $this->record($this->http->patch('/v1/subscription-items/'.$this->id($itemId), $params));
    }

    /**
     * Parâmetros: `proration`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function deleteItem(string $itemId, array $params = []): array
    {
        return $this->record($this->http->delete('/v1/subscription-items/'.$this->id($itemId), $params));
    }
}
