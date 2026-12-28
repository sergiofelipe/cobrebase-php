<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class InstallmentPlans extends Resource
{
    /**
     * Filtros: `limit`, `page`, `customer_id`, `status`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/installment-plans', $params);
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
    public function retrieve(string $planId): array
    {
        return $this->record($this->http->get('/v1/installment-plans/'.$this->id($planId)));
    }

    /**
     * Obrigatórios: `customer_id`, `description`, `count`, `amount_mode`, `total`, `payment_method`,
     * `first_due_at`.
     * Opcionais: `accepted_payment_methods`, `dunning_rule_id`, `coupon_id`, `late_fees`,
     * `issue_days_before_due`, `split`, `metadata`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/installment-plans', $params, $options));
    }

    /**
     * Campos: `description`, `payment_method`, `late_fees`, `issue_days_before_due`, `split`, `metadata`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $planId, array $params): array
    {
        return $this->record($this->http->patch('/v1/installment-plans/'.$this->id($planId), $params));
    }

    /**
     * Anula as parcelas em aberto.
     *
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function cancel(string $planId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/installment-plans/'.$this->id($planId).'/cancel', [], $options));
    }

    /**
     * Envia o carnê ao cliente pelo canal escolhido.
     * Obrigatórios: `channel`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function send(string $planId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/installment-plans/'.$this->id($planId).'/send', $params, $options));
    }
}
