<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Payments extends Resource
{
    /**
     * Filtros: `limit`, `page`, `customer_id`, `invoice_id`, `status`, `method`, `provider_payment_id`,
     * `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/payments', $params);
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
    public function retrieve(string $paymentId): array
    {
        return $this->record($this->http->get('/v1/payments/'.$this->id($paymentId)));
    }

    /**
     * Estorna. Sem `amount`, estorna tudo que resta.
     * Campos: `amount`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function refund(string $paymentId, array $params = [], array $options = []): array
    {
        return $this->record($this->http->post('/v1/payments/'.$this->id($paymentId).'/refund', $params, $options));
    }
}
