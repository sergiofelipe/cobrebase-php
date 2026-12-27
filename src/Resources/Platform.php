<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Normalize;
use CobreBase\Page;
use CobreBase\Resource;

final class CheckoutSessions extends Resource
{
    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function create(array $params, array $options = []): array
    {
        return Normalize::checkoutSessionFromApi($this->record($this->http->post('/v1/checkout-sessions', $params, $options)));
    }

    /** @return array<string, mixed> */
    public function retrieve(string $sessionId): array
    {
        return Normalize::checkoutSessionFromApi($this->record($this->http->get('/v1/checkout-sessions/'.$this->id($sessionId))));
    }

    /** @return array<string, mixed> */
    private function record(mixed $value): array
    {
        if (! is_array($value)) {
            throw new \CobreBase\CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }

        return $value;
    }
}

final class CustomerPortal extends Resource
{
    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function createSession(array $params, array $options = []): array
    {
        return Normalize::portalSessionFromApi($this->record($this->http->post('/v1/customer-portal/sessions', $params, $options)));
    }

    /** @return array<string, mixed> */
    private function record(mixed $value): array
    {
        if (! is_array($value)) {
            throw new \CobreBase\CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }

        return $value;
    }
}

final class WebhookEndpoints extends Resource
{
    /** @param array<string, mixed> $params */
    public function list(array $params = []): Page
    {
        return Page::fromApi(
            $this->http->get('/v1/webhook-endpoints', $params),
            fn (int $page): Page => $this->list([...$params, 'page' => $page]),
            [Normalize::class, 'webhookEndpointFromApi'],
        );
    }

    /** @param array<string, mixed> $params */
    public function all(array $params = []): \Generator
    {
        yield from $this->list($params)->autoPagingIterator();
    }

    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function create(array $params, array $options = []): array
    {
        return Normalize::webhookEndpointFromApi($this->record($this->http->post('/v1/webhook-endpoints', $params, $options)));
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public function retrieve(string $endpointId, array $params = []): array
    {
        return Normalize::webhookEndpointFromApi($this->record($this->http->get('/v1/webhook-endpoints/'.$this->id($endpointId), $params)));
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public function update(string $endpointId, array $params): array
    {
        return Normalize::webhookEndpointFromApi($this->record($this->http->patch('/v1/webhook-endpoints/'.$this->id($endpointId), $params)));
    }

    public function delete(string $endpointId): mixed
    {
        return $this->http->delete('/v1/webhook-endpoints/'.$this->id($endpointId));
    }

    /** @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function resend(string $endpointId, string $deliveryId, array $options = []): array
    {
        return Normalize::webhookDeliveryFromApi($this->record($this->http->post(
            '/v1/webhook-endpoints/'.$this->id($endpointId).'/deliveries/'.$this->id($deliveryId).'/resend',
            [],
            $options,
        )));
    }

    /** @return array<string, mixed> */
    private function record(mixed $value): array
    {
        if (! is_array($value)) {
            throw new \CobreBase\CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }

        return $value;
    }
}

final class Events extends Resource
{
    /** @param array<string, mixed> $params */
    public function list(array $params = []): Page
    {
        return Page::fromApi(
            $this->http->get('/v1/events', $params),
            fn (int $page): Page => $this->list([...$params, 'page' => $page]),
        );
    }

    /** @param array<string, mixed> $params */
    public function all(array $params = []): \Generator
    {
        yield from $this->list($params)->autoPagingIterator();
    }

    /** @return array<string, mixed> */
    public function retrieve(string $eventId): array
    {
        $value = $this->http->get('/v1/events/'.$this->id($eventId));
        if (! is_array($value)) {
            throw new \CobreBase\CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }

        return $value;
    }
}

final class Meters extends Resource
{
    /** @param array<string, mixed> $params */
    public function list(array $params = []): Page
    {
        return Page::fromApi(
            $this->http->get('/v1/meters', $params),
            fn (int $page): Page => $this->list([...$params, 'page' => $page]),
            [Normalize::class, 'meterFromApi'],
        );
    }

    /** @param array<string, mixed> $params */
    public function all(array $params = []): \Generator
    {
        yield from $this->list($params)->autoPagingIterator();
    }
}

final class MeterEvents extends Resource
{
    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function create(array $params, array $options = []): array
    {
        $value = $this->http->post('/v1/meter-events', $params, $options);
        if (! is_array($value)) {
            throw new \CobreBase\CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }

        return Normalize::meterEventFromApi($value);
    }
}
