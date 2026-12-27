<?php

declare(strict_types=1);

namespace CobreBase;

final class Webhook
{
    public const TOLERANCE_SECONDS = 300;

    /**
     * Valida `CobreBase-Signature: t=<unix>,v1=<hex>` e devolve o evento.
     * `$payload` é o body cru, antes do json_decode.
     *
     * @return array<string, mixed>
     */
    public static function constructEvent(
        string $payload,
        ?string $header,
        string $secret,
        int $toleranceSeconds = self::TOLERANCE_SECONDS,
        ?int $now = null,
    ): array {
        if (! self::verify($payload, $header, $secret, $toleranceSeconds, $now)) {
            throw new WebhookSignatureError('Assinatura do webhook inválida ou expirada.');
        }

        try {
            $parsed = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new WebhookSignatureError('O body do webhook não é JSON.');
        }

        if (! self::isEvent($parsed)) {
            throw new WebhookSignatureError('O body do webhook não é um evento.');
        }

        return $parsed;
    }

    public static function verify(
        string $payload,
        ?string $header,
        string $secret,
        int $toleranceSeconds = self::TOLERANCE_SECONDS,
        ?int $now = null,
    ): bool {
        if ($header === null || $header === '' || $secret === '') {
            return false;
        }
        if (! preg_match('/t=(\d+),v1=([a-f0-9]+)/i', $header, $matches)) {
            return false;
        }

        $timestamp = (int) $matches[1];
        $signature = strtolower($matches[2]);
        $current = $now ?? time();
        if (abs($current - $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        if (strlen($expected) !== strlen($signature)) {
            return false;
        }

        return hash_equals($expected, $signature);
    }

    public static function sign(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        return 't='.$timestamp.',v1='.$signature;
    }

    private static function isEvent(mixed $value): bool
    {
        return is_array($value)
            && ($value['object'] ?? null) === 'event'
            && is_string($value['id'] ?? null)
            && is_string($value['type'] ?? null)
            && is_array($value['data'] ?? null)
            && array_key_exists('object', $value['data']);
    }
}
