<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class WebhookEndpoints extends Resource
{
    /**
     * Filtros: `limit`, `page`, `status`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/webhook-endpoints', $params);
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
     * `params` pagina as entregas em `deliveries`.
     * Parâmetros: `limit`, `page`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function retrieve(string $endpointId, array $params = []): array
    {
        return $this->record($this->http->get('/v1/webhook-endpoints/'.$this->id($endpointId), $params));
    }

    /**
     * `secret` vem só nesta resposta. Guarde.
     * Obrigatórios: `url`, `events`.
     * Opcionais: `status`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/webhook-endpoints', $params, $options));
    }

    /**
     * Campos: `url`, `events`, `status`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $endpointId, array $params): array
    {
        return $this->record($this->http->patch('/v1/webhook-endpoints/'.$this->id($endpointId), $params));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $endpointId): array
    {
        return $this->record($this->http->delete('/v1/webhook-endpoints/'.$this->id($endpointId)));
    }

    /**
     * Troca o secret. O novo vem só nesta resposta. Até o anterior vencer, cada entrega sai assinada com os dois.
     * Campos: `overlap_hours`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function rotateSecret(string $endpointId, array $params = [], array $options = []): array
    {
        return $this->record($this->http->post('/v1/webhook-endpoints/'.$this->id($endpointId).'/rotate-secret', $params, $options));
    }

    /**
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function resend(string $endpointId, string $deliveryId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/webhook-endpoints/'.$this->id($endpointId).'/deliveries/'.$this->id($deliveryId).'/resend', [], $options));
    }

    /**
     * Reenvia as entregas escolhidas.
     * Obrigatórios: `delivery_ids`.
     * Opcionais: `ordered`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function resendMany(string $endpointId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/webhook-endpoints/'.$this->id($endpointId).'/deliveries/resend', $params, $options));
    }

    /**
     * Reenvia as entregas que falharam.
     * Campos: `limit`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function resendFailed(string $endpointId, array $params = [], array $options = []): array
    {
        return $this->record($this->http->post('/v1/webhook-endpoints/'.$this->id($endpointId).'/deliveries/resend-failed', $params, $options));
    }
}
