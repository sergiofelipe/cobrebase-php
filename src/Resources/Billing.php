<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Normalize;
use CobreBase\Page;
use CobreBase\Resource;

final class Customers extends Resource
{
    /** @param array<string, mixed> $params */
    public function list(array $params = []): Page
    {
        return Page::fromApi(
            $this->http->get('/v1/customers', $params),
            fn (int $page): Page => $this->list([...$params, 'page' => $page]),
        );
    }

    /** @param array<string, mixed> $params */
    public function all(array $params = []): \Generator
    {
        yield from $this->list($params)->autoPagingIterator();
    }

    /** @return array<string, mixed> */
    public function retrieve(string $customerId): array
    {
        return $this->record($this->http->get('/v1/customers/'.$this->id($customerId)));
    }

    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/customers', $params, $options));
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public function update(string $customerId, array $params): array
    {
        return $this->record($this->http->patch('/v1/customers/'.$this->id($customerId), $params));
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

final class Subscriptions extends Resource
{
    /** @param array<string, mixed> $params */
    public function list(array $params = []): Page
    {
        return Page::fromApi(
            $this->http->get('/v1/subscriptions', $params),
            fn (int $page): Page => $this->list([...$params, 'page' => $page]),
        );
    }

    /** @param array<string, mixed> $params */
    public function all(array $params = []): \Generator
    {
        yield from $this->list($params)->autoPagingIterator();
    }

    /** @return array<string, mixed> */
    public function retrieve(string $subscriptionId): array
    {
        return $this->record($this->http->get('/v1/subscriptions/'.$this->id($subscriptionId)));
    }

    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/subscriptions', $params, $options));
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public function update(string $subscriptionId, array $params): array
    {
        return $this->record($this->http->patch(
            '/v1/subscriptions/'.$this->id($subscriptionId),
            Normalize::subscriptionUpdateBody($params),
        ));
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public function cancel(string $subscriptionId, array $params = []): array
    {
        return $this->update($subscriptionId, [...$params, 'status' => 'canceled']);
    }

    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function extendTrial(string $subscriptionId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/subscriptions/'.$this->id($subscriptionId).'/trial', $params, $options));
    }

    /** @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function issueInvoice(string $subscriptionId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/subscriptions/'.$this->id($subscriptionId).'/invoices', [], $options));
    }

    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function createItem(string $subscriptionId, array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/subscriptions/'.$this->id($subscriptionId).'/items', $params, $options));
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public function updateItem(string $itemId, array $params): array
    {
        return $this->record($this->http->patch('/v1/subscription-items/'.$this->id($itemId), $params));
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public function deleteItem(string $itemId, array $params = []): array
    {
        return $this->record($this->http->delete('/v1/subscription-items/'.$this->id($itemId), $params));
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

final class Invoices extends Resource
{
    /** @param array<string, mixed> $params */
    public function list(array $params = []): Page
    {
        return Page::fromApi(
            $this->http->get('/v1/invoices', $params),
            fn (int $page): Page => $this->list([...$params, 'page' => $page]),
        );
    }

    /** @param array<string, mixed> $params */
    public function all(array $params = []): \Generator
    {
        yield from $this->list($params)->autoPagingIterator();
    }

    /** @return array<string, mixed> */
    public function retrieve(string $invoiceId): array
    {
        return $this->record($this->http->get('/v1/invoices/'.$this->id($invoiceId)));
    }

    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices', Normalize::invoiceCreateBody($params), $options));
    }

    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function charge(string $invoiceId, array $params = [], array $options = []): array
    {
        return $this->record($this->http->post('/v1/invoices/'.$this->id($invoiceId).'/charge', $params, $options));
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

final class Payments extends Resource
{
    /** @param array<string, mixed> $params */
    public function list(array $params = []): Page
    {
        return Page::fromApi(
            $this->http->get('/v1/payments', $params),
            fn (int $page): Page => $this->list([...$params, 'page' => $page]),
        );
    }

    /** @param array<string, mixed> $params */
    public function all(array $params = []): \Generator
    {
        yield from $this->list($params)->autoPagingIterator();
    }

    /** @return array<string, mixed> */
    public function retrieve(string $paymentId): array
    {
        return $this->record($this->http->get('/v1/payments/'.$this->id($paymentId)));
    }

    /** @param array<string, mixed> $params
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function refund(string $paymentId, array $params = [], array $options = []): array
    {
        return $this->record($this->http->post('/v1/payments/'.$this->id($paymentId).'/refund', $params, $options));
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
