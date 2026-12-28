<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Resource;

final class CustomerPortal extends Resource
{
    /**
     * Obrigatórios: `customer_id`.
     * Opcionais: `return_url`, `expires_in_minutes`.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $options
     * @return array<string, mixed>
     */
    public function createSession(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/customer-portal/sessions', $params, $options));
    }
}
