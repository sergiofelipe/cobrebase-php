<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\CobreBaseError;
use CobreBase\Normalize;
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

    /** @return array<string, mixed> */
    private function record(mixed $value): array
    {
        if (! is_array($value)) {
            throw new CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }

        return $value;
    }
}

final class TestClocks extends Resource
{
    /** @param array<string, mixed> $params frozen_time obrigatório, name opcional.
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function create(array $params, array $options = []): array
    {
        return Normalize::testClockFromApi($this->record($this->http->post('/v1/test_clocks', $params, $options)));
    }

    /** @return array<string, mixed> */
    public function retrieve(string $clockId): array
    {
        return Normalize::testClockFromApi($this->record($this->http->get('/v1/test_clocks/'.$this->id($clockId))));
    }

    /** @param array<string, mixed> $params frozen_time
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function advance(string $clockId, array $params, array $options = []): array
    {
        return Normalize::testClockFromApi($this->record($this->http->post(
            '/v1/test_clocks/'.$this->id($clockId).'/advance',
            $params,
            $options,
        )));
    }

    /**
     * O advance volta na hora. Este método faz GET até status ready.
     *
     * @param callable(int, ?int): void|null $sleeper
     * @return array<string, mixed>
     */
    public function waitUntilReady(string $clockId, int $attempts = 60, ?callable $sleeper = null): array
    {
        $sleep = $sleeper ?? static function (int $attempt): void {
            usleep(min(200 * (2 ** ($attempt - 1)), 2_000_000));
        };
        $clock = [];
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $clock = $this->retrieve($clockId);
            if (($clock['status'] ?? '') === 'ready') {
                return $clock;
            }
            if ($attempt === $attempts) {
                break;
            }
            $sleep($attempt, null);
        }

        throw new CobreBaseError(0, 'api_error', 'timeout', "Test clock {$clockId} não ficou ready.", null);
    }

    /** @return array<string, mixed> */
    private function record(mixed $value): array
    {
        if (! is_array($value)) {
            throw new CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um objeto inesperado.', null);
        }

        return $value;
    }
}
