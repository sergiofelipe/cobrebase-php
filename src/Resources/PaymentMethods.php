<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class PaymentMethods extends Resource
{
    /**
     * Filtros: `limit`, `page`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(string $customerId, array $params = []): Page
    {
        return $this->page('/v1/customers/'.$this->id($customerId).'/payment-methods', $params);
    }

    /**
     * Percorre todas as páginas.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, array<string, mixed>>
     */
    public function all(string $customerId, array $params = []): \Generator
    {
        yield from $this->list($customerId, $params)->autoPagingIterator();
    }

    /**
     * Campos: `provider_token`, `brand`, `last4`, `exp_month`, `exp_year`, `make_default`.
     * Número de cartão e CVV não são aceitos: para um cartão novo, use o checkout.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(string $customerId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/customers/'.$this->id($customerId).'/payment-methods', $params, $options));
    }

    /**
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function setDefault(string $customerId, string $paymentMethodId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/customers/'.$this->id($customerId).'/payment-methods/'.$this->id($paymentMethodId).'/default', [], $options));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $customerId, string $paymentMethodId): array
    {
        return $this->record($this->http->delete('/v1/customers/'.$this->id($customerId).'/payment-methods/'.$this->id($paymentMethodId)));
    }
}
