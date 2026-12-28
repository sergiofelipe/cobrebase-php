<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Coupons extends Resource
{
    /**
     * Filtros: `limit`, `page`, `code`, `active`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/coupons', $params);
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
    public function retrieve(string $couponId): array
    {
        return $this->record($this->http->get('/v1/coupons/'.$this->id($couponId)));
    }

    /**
     * Obrigatórios: `code`, `name`, `type`, `value`, `duration`, `channels`.
     * Opcionais: `duration_in_months`, `catalog_scope`, `product_ids`, `price_ids`, `minimum_amount`,
     * `maximum_discount`, `first_time_only`, `once_per_customer`, `exclusive`, `payment_methods`,
     * `max_redemptions`, `active`, `starts_at`, `expires_at`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/coupons', $params, $options));
    }

    /**
     * Campos: `name`, `active`, `max_redemptions`, `starts_at`, `expires_at`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $couponId, array $params): array
    {
        return $this->record($this->http->patch('/v1/coupons/'.$this->id($couponId), $params));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $couponId): array
    {
        return $this->record($this->http->delete('/v1/coupons/'.$this->id($couponId)));
    }

    /**
     * Confere o cupom para uma compra e devolve o desconto, sem consumir uso.
     * Obrigatórios: `code`, `amount`.
     * Opcionais: `channel`, `customer_id`, `payment_method`, `product_ids`, `price_ids`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function validate(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/coupons/validate', $params, $options));
    }

    /**
     * Usos de cupons: quem usou, em qual cobrança e com qual desconto.
     * Filtros: `limit`, `page`, `coupon_id`, `customer_id`, `subscription_id`, `invoice_id`,
     * `installment_plan_id`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function listRedemptions(array $params = []): Page
    {
        return $this->page('/v1/coupon-redemptions', $params);
    }

    /**
     * Percorre todas as páginas.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, array<string, mixed>>
     */
    public function allRedemptions(array $params = []): \Generator
    {
        yield from $this->listRedemptions($params)->autoPagingIterator();
    }
}
