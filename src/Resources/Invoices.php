<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class Invoices extends Resource
{
    /**
     * Filtros: `limit`, `page`, `customer_id`, `subscription_id`, `installment_plan_id`, `status`,
     * `coupon_id`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/invoices', $params);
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
    public function retrieve(string $invoiceId): array
    {
        return $this->record($this->http->get('/v1/invoices/'.$this->id($invoiceId)));
    }

    /**
     * Obrigatórios: `customer_id`, `items`.
     * Opcionais: `due_date`, `payment_method`, `accepted_payment_methods`, `status`, `dunning_rule_id`,
     * `coupon_id`, `late_fees`, `issue_days_before_due`, `split`, `metadata`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices', $params, $options));
    }

    /**
     * Campos: `status`, `due_date`, `payment_method`, `dunning_rule_id`, `late_fees`, `issue_days_before_due`,
     * `split`, `metadata`. `status` aceita `draft`, `open` e `uncollectible`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $invoiceId, array $params): array
    {
        return $this->record($this->http->patch('/v1/invoices/'.$this->id($invoiceId), $params));
    }

    /**
     * Troca todos os itens da fatura.
     * Obrigatórios: `items`.
     * Opcionais: `due_date`, `payment_method`, `accepted_payment_methods`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function replaceItems(string $invoiceId, array $params): array
    {
        return $this->record($this->http->put('/v1/invoices/'.$this->id($invoiceId).'/items', $params));
    }

    /**
     * Acrescenta uma linha de desconto (valor negativo) ou de acréscimo.
     * Obrigatórios: `description`, `amount`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function adjust(string $invoiceId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices/'.$this->id($invoiceId).'/adjustments', $params, $options));
    }

    /**
     * Gera a cobrança e devolve o pagamento. Fatura de valor zero é quitada na hora e volta ela mesma:
     * confira `object`.
     * Campos: `method`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function charge(string $invoiceId, array $params = [], array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices/'.$this->id($invoiceId).'/charge', $params, $options));
    }

    /**
     * Registra um pagamento recebido por fora.
     * Campos: `method`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function markPaid(string $invoiceId, array $params = [], array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices/'.$this->id($invoiceId).'/mark-paid', $params, $options));
    }

    /**
     * Anula a fatura e a cobrança pendente.
     *
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function void(string $invoiceId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices/'.$this->id($invoiceId).'/void', [], $options));
    }

    /**
     * Envia agora um lembrete ao cliente.
     *
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function remind(string $invoiceId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices/'.$this->id($invoiceId).'/remind', [], $options));
    }

    /**
     * Envia agora o passo atual da régua de cobrança.
     *
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function runDunning(string $invoiceId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices/'.$this->id($invoiceId).'/dunning', [], $options));
    }
}
