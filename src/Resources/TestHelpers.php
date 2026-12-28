<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\Resource;

final class TestHelpers extends Resource
{
    /** @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function confirmPayment(string $paymentId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/test_helpers/payments/'.$this->id($paymentId).'/confirm', [], $options));
    }

    /** @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function failPayment(string $paymentId, string $code, array $options = []): array
    {
        return $this->record($this->http->post('/v1/test_helpers/payments/'.$this->id($paymentId).'/fail', ['code' => $code], $options));
    }

    /** @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function expirePayment(string $paymentId, array $options = []): array
    {
        return $this->record($this->http->post('/v1/test_helpers/payments/'.$this->id($paymentId).'/expire', [], $options));
    }

    /** @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function payLate(string $paymentId, int $daysLate, array $options = []): array
    {
        return $this->record($this->http->post(
            '/v1/test_helpers/payments/'.$this->id($paymentId).'/pay_late',
            ['days_late' => $daysLate],
            $options,
        ));
    }

    /** @param array<string, mixed> $body
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function fixture(string $event, array $body = [], array $options = []): array
    {
        return $this->record($this->http->post('/v1/test_helpers/fixtures/'.$this->id($event), $body, $options));
    }
}
