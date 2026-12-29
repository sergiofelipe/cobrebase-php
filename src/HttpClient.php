<?php

declare(strict_types=1);

namespace CobreBase;

final class HttpClient
{
    public const DEFAULT_BASE_URL = 'https://api.cobrebase.com.br';

    private string $apiKey;

    private string $baseUrl;

    private int $timeoutMs;

    private int $maxAttempts;

    /** @var (callable(string, string, array<string, string>, ?string): array{status: int, body: string, headers?: array<string, string>})|null */
    private $handler;

    /** @var (callable(int): void)|null */
    private $sleeper;

    /** @param array<string, mixed>|string $apiKeyOrOptions */
    public function __construct(array|string $apiKeyOrOptions)
    {
        $options = is_string($apiKeyOrOptions) ? ['api_key' => $apiKeyOrOptions] : $apiKeyOrOptions;
        $apiKey = trim((string) ($options['api_key'] ?? ''));
        if ($apiKey === '') {
            throw new CobreBaseError(0, 'authentication_error', 'authentication_error', 'Informe a chave de API (cb_test_... ou cb_live_...).', 'api_key');
        }
        if (! str_starts_with($apiKey, 'cb_test_') && ! str_starts_with($apiKey, 'cb_live_')) {
            throw new CobreBaseError(0, 'authentication_error', 'authentication_error', 'A chave de API precisa começar com cb_test_ ou cb_live_.', 'api_key');
        }

        $baseUrl = (string) ($options['base_url'] ?? self::DEFAULT_BASE_URL);
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeoutMs = (int) ($options['timeout_ms'] ?? 30000);
        // `max_network_retries` são as tentativas extras, como nos SDKs de TypeScript e Python. `max_attempts` (total) ainda é aceito.
        $this->maxAttempts = array_key_exists('max_network_retries', $options)
            ? 1 + max(0, (int) $options['max_network_retries'])
            : max(1, (int) ($options['max_attempts'] ?? 3));
        $this->handler = $options['handler'] ?? null;
        $this->sleeper = $options['sleeper'] ?? null;
    }

    /** @param array<string, mixed> $query
     * @param array<string, mixed> $options */
    public function get(string $path, array $query = [], array $options = []): mixed
    {
        return $this->request('GET', $path, null, $query, $options);
    }

    /** @param array<string, mixed> $options */
    public function post(string $path, mixed $body = null, array $options = []): mixed
    {
        return $this->request('POST', $path, $body ?? [], [], $options);
    }

    /** @param array<string, mixed> $options */
    public function patch(string $path, mixed $body = null, array $options = []): mixed
    {
        return $this->request('PATCH', $path, $body ?? [], [], $options);
    }

    /** @param array<string, mixed> $options */
    public function put(string $path, mixed $body = null, array $options = []): mixed
    {
        return $this->request('PUT', $path, $body ?? [], [], $options);
    }

    /** @param array<string, mixed> $query
     * @param array<string, mixed> $options */
    public function delete(string $path, array $query = [], array $options = []): mixed
    {
        return $this->request('DELETE', $path, null, $query, $options);
    }

    /**
     * POST gera a Idempotency-Key uma vez. Rede, 409 de corrida, 429 e 5xx repetem com essa mesma chave.
     *
     * @param array<string, scalar|null> $query
     * @param array<string, mixed> $options
     */
    public function request(string $method, string $path, mixed $body = null, array $query = [], array $options = []): mixed
    {
        $idempotencyKey = null;
        if ($method === 'POST') {
            $idempotencyKey = $options['idempotency_key'] ?? self::uuid();
        }
        $payload = null;
        if ($body !== null && $method !== 'GET' && $method !== 'DELETE') {
            $payload = json_encode(self::asJsonObject($body), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        $url = $this->url($path, $query);
        $last = null;

        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            $headers = [
                'Authorization' => 'Bearer '.$this->apiKey,
                'Accept' => 'application/json',
                'User-Agent' => 'CobreBase-PHP/'.CobreBase::VERSION,
            ];
            if ($payload !== null) {
                $headers['Content-Type'] = 'application/json';
            }
            if (is_string($idempotencyKey) && $idempotencyKey !== '') {
                $headers['Idempotency-Key'] = $idempotencyKey;
            }

            try {
                $response = $this->send($method, $url, $headers, $payload);
            } catch (CobreBaseError $error) {
                throw $error;
            } catch (\Throwable $error) {
                $timedOut = $error instanceof TimeoutException;
                $last = new CobreBaseError(
                    0,
                    'api_error',
                    $timedOut ? 'timeout' : 'connection_error',
                    $timedOut ? 'Timeout após '.$this->timeoutMs.'ms.' : ($error->getMessage() !== '' ? $error->getMessage() : 'Falha de rede.'),
                    null,
                );
                // PATCH, PUT e DELETE não levam chave de idempotência: se a resposta se perdeu, repetir pode aplicar duas vezes.
                if ($attempt === $this->maxAttempts || ! in_array($method, ['GET', 'POST'], true)) {
                    throw $last;
                }
                $this->pause($attempt, null);
                continue;
            }

            $status = (int) $response['status'];
            $parsed = $this->decode((string) ($response['body'] ?? ''), $status);
            // A API não redireciona: um 3xx é erro.
            $error = $status >= 300 ? CobreBaseError::fromResponse($status, $parsed) : null;
            // Só o 409 de corrida entra: a mesma chave ainda está em andamento e a resposta sai em instantes.
            $race = $status === 409 && $error?->apiCode === 'idempotency_in_progress';
            $safe = in_array($method, ['GET', 'POST'], true);
            if ($error !== null && ($status === 429 || ($safe && ($race || $status >= 500)))) {
                $last = $error;
                if ($attempt === $this->maxAttempts) {
                    throw $last;
                }
                $retryAfter = isset($response['headers']['retry-after']) ? (int) $response['headers']['retry-after'] : null;
                $this->pause($attempt, $retryAfter !== null && $retryAfter > 0 ? $retryAfter : null);
                continue;
            }
            if ($error !== null) {
                throw $error;
            }

            return $parsed;
        }

        throw $last ?? new CobreBaseError(0, 'api_error', 'api_error', 'Falha de rede.', null);
    }

    /** @param array<string, scalar|null> $query */
    private function url(string $path, array $query): string
    {
        $path = str_starts_with($path, '/') ? $path : '/'.$path;
        $url = $this->baseUrl.$path;
        $pairs = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            $pairs[$key] = is_bool($value) ? ($value ? 'true' : 'false') : $value;
        }
        if ($pairs === []) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query($pairs, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string, headers: array<string, string>}
     */
    private function send(string $method, string $url, array $headers, ?string $payload): array
    {
        if ($this->handler !== null) {
            $response = ($this->handler)($method, $url, $headers, $payload);
            $responseHeaders = [];
            foreach ($response['headers'] ?? [] as $name => $value) {
                $responseHeaders[strtolower((string) $name)] = (string) $value;
            }

            return [
                'status' => (int) $response['status'],
                'body' => (string) ($response['body'] ?? ''),
                'headers' => $responseHeaders,
            ];
        }

        $ch = curl_init($url);
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name.': '.$value;
        }
        $curlOptions = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT_MS => $this->timeoutMs,
            CURLOPT_FOLLOWLOCATION => false,
        ];
        if ($payload !== null) {
            $curlOptions[CURLOPT_POSTFIELDS] = $payload;
        }
        curl_setopt_array($ch, $curlOptions);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $message = curl_error($ch);
            $timedOut = curl_errno($ch) === CURLE_OPERATION_TIMEDOUT;
            curl_close($ch);
            if ($timedOut) {
                throw new TimeoutException($message !== '' ? $message : 'Timeout.');
            }
            throw new \RuntimeException($message !== '' ? $message : 'Falha de rede.');
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        return [
            'status' => $status,
            'body' => substr($raw, $headerSize),
            'headers' => self::parseHeaders(substr($raw, 0, $headerSize)),
        ];
    }

    private function decode(string $body, int $status = 200): mixed
    {
        if (trim($body) === '') {
            return null;
        }
        try {
            return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            // Página de erro de um proxy no caminho: vale o status, não o corpo.
            if ($status >= 300) {
                return null;
            }
            throw new CobreBaseError(0, 'api_error', 'api_error', 'A API devolveu um corpo que não é JSON.', null);
        }
    }

    private function pause(int $attempt, ?int $retryAfterSeconds): void
    {
        if ($this->sleeper !== null) {
            ($this->sleeper)($attempt, $retryAfterSeconds);

            return;
        }
        $ms = $retryAfterSeconds !== null ? min($retryAfterSeconds * 1000, 60000) : min(200 * (2 ** ($attempt - 1)), 5000);
        usleep($ms * 1000);
    }

    private static function asJsonObject(mixed $body): mixed
    {
        if ($body === []) {
            return new \stdClass();
        }

        return $body;
    }

    /** @return array<string, string> */
    private static function parseHeaders(string $raw): array
    {
        $headers = [];
        foreach (preg_split("/\r\n|\n|\r/", $raw) ?: [] as $line) {
            $pos = strpos($line, ':');
            if ($pos === false) {
                continue;
            }
            $headers[strtolower(trim(substr($line, 0, $pos)))] = trim(substr($line, $pos + 1));
        }

        return $headers;
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
    }
}
