<?php

declare(strict_types=1);

namespace CobreBase\Tests;

use CobreBase\CobreBaseError;
use CobreBase\HttpClient;
use PHPUnit\Framework\TestCase;

final class HttpClientTest extends TestCase
{
    public function testRetries500And429WithTheSameIdempotencyKey(): void
    {
        $keys = [];
        $http = $this->client(function (string $method, string $url, array $headers) use (&$keys): array {
            $keys[] = $headers['Idempotency-Key'] ?? null;
            $this->assertSame('POST', $method);
            $this->assertSame('http://api.test/v1/customers', $url);
            $this->assertSame('Bearer cb_test_secret', $headers['Authorization']);
            if (count($keys) < 3) {
                $status = count($keys) === 1 ? 500 : 429;

                return [
                    'status' => $status,
                    'body' => '{"error":{"type":"api_error","code":"api_error","message":"boom","param":null}}',
                    'headers' => $status === 429 ? ['Retry-After' => '0'] : [],
                ];
            }

            return ['status' => 201, 'body' => '{"id":"cus_1","object":"customer"}'];
        });

        $created = $http->post('/v1/customers', ['name' => 'Ada']);
        $this->assertSame('cus_1', $created['id']);
        $this->assertCount(3, $keys);
        $this->assertSame($keys[0], $keys[1]);
        $this->assertSame($keys[1], $keys[2]);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/i', (string) $keys[0]);
    }

    public function testSendsUserAgentAndDoesNotRetryPatchOn500(): void
    {
        $agents = [];
        $http = new HttpClient([
            'api_key' => 'cb_test_secret',
            'base_url' => 'http://api.test',
            'max_network_retries' => 3,
            'sleeper' => static function (): void {},
            'handler' => function (string $method, string $url, array $headers) use (&$agents): array {
                $agents[] = $headers['User-Agent'] ?? null;

                return ['status' => 500, 'body' => '{"error":{"type":"api_error","code":"api_error","message":"boom","param":null}}'];
            },
        ]);

        try {
            $http->patch('/v1/customers/cus_1', ['name' => 'Ada']);
            $this->fail('Deveria lançar.');
        } catch (CobreBaseError $error) {
            $this->assertSame(500, $error->status);
        }
        $this->assertCount(1, $agents);
        $this->assertStringStartsWith('CobreBase-PHP/', (string) $agents[0]);
    }

    public function testHtmlErrorPageAndTimeoutKeepTheirMeaning(): void
    {
        $http = new HttpClient([
            'api_key' => 'cb_test_secret',
            'base_url' => 'http://api.test',
            'max_network_retries' => 0,
            'handler' => static fn (): array => ['status' => 403, 'body' => '<html>error code: 1010</html>'],
        ]);
        try {
            $http->get('/v1/customers');
            $this->fail('Deveria lançar.');
        } catch (CobreBaseError $error) {
            $this->assertSame(403, $error->status);
        }

        $slow = new HttpClient([
            'api_key' => 'cb_test_secret',
            'base_url' => 'http://api.test',
            'max_network_retries' => 0,
            'handler' => static function (): array {
                throw new \CobreBase\TimeoutException('lento');
            },
        ]);
        try {
            $slow->get('/v1/customers');
            $this->fail('Deveria lançar.');
        } catch (CobreBaseError $error) {
            $this->assertSame('timeout', $error->apiCode);
        }
    }

    public function testDoesNotRetry422AndSkipsIdempotencyKeyOnGet(): void
    {
        $calls = [];
        $http = $this->client(function (string $method, string $url, array $headers) use (&$calls): array {
            $calls[] = [$method, $url, $headers['Idempotency-Key'] ?? null];
            if ($method === 'GET') {
                return ['status' => 200, 'body' => '{"data":[],"links":{"first":null,"last":null,"prev":null,"next":null},"meta":{"current_page":1,"last_page":1,"per_page":10,"total":0}}'];
            }

            return [
                'status' => 422,
                'body' => '{"error":{"type":"invalid_request_error","code":"validation_error","message":"Nome obrigatório.","param":"name"}}',
            ];
        });

        try {
            $http->post('/v1/customers', []);
            $this->fail('deveria ter lançado');
        } catch (CobreBaseError $error) {
            $this->assertSame(422, $error->status);
            $this->assertSame('invalid_request_error', $error->type);
            $this->assertSame('validation_error', $error->apiCode);
            $this->assertSame('name', $error->param);
            $this->assertSame('Nome obrigatório.', $error->getMessage());
        }

        $this->assertCount(1, $calls);
        $page = $http->get('/v1/customers', ['limit' => 10, 'page' => 2]);
        $this->assertSame([], $page['data']);
        $this->assertNull($calls[1][2]);
        $this->assertStringContainsString('limit=10', $calls[1][1]);
        $this->assertStringContainsString('page=2', $calls[1][1]);
    }

    public function testRetriesNetworkFailureWithTheSameKey(): void
    {
        $keys = [];
        $http = $this->client(function (string $method, string $url, array $headers) use (&$keys): array {
            $keys[] = $headers['Idempotency-Key'];
            if (count($keys) === 1) {
                throw new \RuntimeException('connection reset');
            }

            return ['status' => 200, 'body' => '{"ok":true}'];
        });

        $body = $http->post('/v1/customers', ['name' => 'Ada'], ['idempotency_key' => 'criar-ada']);
        $this->assertTrue($body['ok']);
        $this->assertSame(['criar-ada', 'criar-ada'], $keys);
    }

    public function testRetriesOnlyTheIdempotencyRace(): void
    {
        $keys = [];
        $code = 'idempotency_in_progress';
        $http = $this->client(function (string $method, string $url, array $headers) use (&$keys, &$code): array {
            $keys[] = $headers['Idempotency-Key'];
            if (count($keys) === 2) {
                return ['status' => 201, 'body' => '{"id":"cus_1"}'];
            }

            return ['status' => 409, 'body' => json_encode(['error' => ['type' => 'idempotency_error', 'code' => $code, 'message' => 'x', 'param' => null]])];
        });

        $this->assertSame('cus_1', $http->post('/v1/customers', ['name' => 'Ada'])['id']);
        $this->assertSame($keys[0], $keys[1]);

        $code = 'idempotency_error';
        try {
            $http->post('/v1/customers', ['name' => 'Bia'], ['idempotency_key' => 'ada']);
            $this->fail('deveria ter lançado');
        } catch (CobreBaseError $error) {
            $this->assertSame('idempotency_error', $error->apiCode);
        }
        $this->assertCount(3, $keys);
    }

    public function testRejectsKeyWithoutPrefix(): void
    {
        $this->expectException(CobreBaseError::class);
        new HttpClient('sk_test_nope');
    }

    /** @param callable $handler */
    private function client(callable $handler): HttpClient
    {
        return new HttpClient([
            'api_key' => 'cb_test_secret',
            'base_url' => 'http://api.test',
            'max_attempts' => 3,
            'sleeper' => static function (): void {},
            'handler' => $handler,
        ]);
    }
}
