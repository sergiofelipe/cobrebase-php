<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Page;
use CobreBase\Resource;

final class DunningRules extends Resource
{
    /**
     * Filtros: `limit`, `page`, `target`, `created_after`, `created_before`.
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('/v1/dunning-rules', $params);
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
    public function retrieve(string $ruleId): array
    {
        return $this->record($this->http->get('/v1/dunning-rules/'.$this->id($ruleId)));
    }

    /**
     * Obrigatórios: `name`.
     * Opcionais: `target`, `is_default`, `retries_enabled`, `max_attempts`, `interval_days`,
     * `after_last_failure`, `steps`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/dunning-rules', $params, $options));
    }

    /**
     * Campos: `name`, `target`, `is_default`, `retries_enabled`, `max_attempts`, `interval_days`,
     * `after_last_failure`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $ruleId, array $params): array
    {
        return $this->record($this->http->patch('/v1/dunning-rules/'.$this->id($ruleId), $params));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $ruleId): array
    {
        return $this->record($this->http->delete('/v1/dunning-rules/'.$this->id($ruleId)));
    }

    /**
     * Obrigatórios: `offset_days`, `channels`, `template`.
     * Opcionais: `enabled`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function createStep(string $ruleId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/dunning-rules/'.$this->id($ruleId).'/steps', $params, $options));
    }

    /**
     * Campos: `offset_days`, `channels`, `template`, `enabled`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function updateStep(string $stepId, array $params): array
    {
        return $this->record($this->http->patch('/v1/dunning-steps/'.$this->id($stepId), $params));
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteStep(string $stepId): array
    {
        return $this->record($this->http->delete('/v1/dunning-steps/'.$this->id($stepId)));
    }
}
