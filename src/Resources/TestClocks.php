<?php

declare(strict_types=1);

namespace CobreBase\Resources;

use CobreBase\CobreBaseError;
use CobreBase\Resource;

final class TestClocks extends Resource
{
    /** @param array<string, mixed> $params frozen_time obrigatório, name opcional.
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function create(array $params, array $options = []): array
    {
        return $this->record($this->http->post('/v1/test_clocks', $params, $options));
    }

    /** @return array<string, mixed> */
    public function retrieve(string $clockId): array
    {
        return $this->record($this->http->get('/v1/test_clocks/'.$this->id($clockId)));
    }

    /** @param array<string, mixed> $params frozen_time
     * @param array<string, mixed> $options
     * @return array<string, mixed> */
    public function advance(string $clockId, array $params, array $options = []): array
    {
        return $this->record($this->http->post(
            '/v1/test_clocks/'.$this->id($clockId).'/advance',
            $params,
            $options,
        ));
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
}
