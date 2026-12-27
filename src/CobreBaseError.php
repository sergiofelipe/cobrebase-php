<?php

declare(strict_types=1);

namespace CobreBase;

/**
 * Erro da API. `status`, `type`, `apiCode`, `message`, `param`.
 * O campo JSON `error.code` fica em `apiCode`: Exception::$code é int.
 */
class CobreBaseError extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $type,
        public readonly string $apiCode,
        string $message,
        public readonly ?string $param,
    ) {
        parent::__construct($message);
    }

    public static function fromResponse(int $status, mixed $body): self
    {
        $error = self::readError($body);

        return new self(
            $status,
            $error['type'] ?? ($status >= 500 ? 'api_error' : 'invalid_request_error'),
            $error['code'] ?? 'api_error',
            $error['message'] ?? "A API respondeu HTTP {$status}.",
            $error['param'] ?? null,
        );
    }

    /** @return array{type: string, code: string, message: string, param: ?string}|null */
    private static function readError(mixed $body): ?array
    {
        if (! is_array($body) || ! isset($body['error']) || ! is_array($body['error'])) {
            return null;
        }
        $error = $body['error'];

        return [
            'type' => is_string($error['type'] ?? null) ? $error['type'] : 'api_error',
            'code' => is_string($error['code'] ?? null) ? $error['code'] : 'api_error',
            'message' => is_string($error['message'] ?? null) ? $error['message'] : 'Erro da API.',
            'param' => is_string($error['param'] ?? null) ? $error['param'] : null,
        ];
    }
}
