<?php

declare(strict_types=1);

namespace CobreBase;

final class Webhook
{
    public const TOLERANCE_SECONDS = 300;

    /** Todos os tipos de evento que a API envia. */
    public const EVENT_TYPES = [
        'customer.created',
        'customer.updated',
        'customer.deleted',
        'subscription.created',
        'subscription.updated',
        'subscription.canceled',
        'subscription.paused',
        'subscription.resumed',
        'subscription.deleted',
        'subscription.trial_will_end',
        'invoice.created',
        'invoice.finalized',
        'invoice.paid',
        'invoice.payment_failed',
        'invoice.updated',
        'invoice.voided',
        'invoice.deleted',
        'invoice.marked_uncollectible',
        'invoice.overdue',
        'payment.created',
        'payment.paid',
        'payment.failed',
        'payment.refunded',
        'payment.updated',
        'payment.partially_refunded',
        'payment.chargeback',
        'payment.deleted',
        'payment.split_settled',
        'payment.split_blocked',
        'payment.split_block_finished',
        'payment.split_canceled',
        'payment_method.created',
        'payment_method.updated',
        'payment_method.deleted',
        'checkout.session.created',
        'checkout.session.completed',
        'checkout.session.failed',
        'checkout.session.expired',
        'checkout_page.completed',
        'checkout_page.created',
        'checkout_page.updated',
        'checkout_page.deleted',
        'checkout_page.failed',
        'usage.recorded',
        'entitlements.updated',
        'installment_plan.created',
        'installment_plan.updated',
        'installment_plan.canceled',
        'installment_plan.deleted',
        'product.created',
        'product.updated',
        'product.deleted',
        'price.created',
        'price.updated',
        'price.deleted',
        'coupon.created',
        'coupon.updated',
        'coupon.deleted',
    ];

    /**
     * Valida `CobreBase-Signature: t=<unix>,v1=<hex>` e devolve o evento.
     * `$payload` é o body cru, antes do json_decode.
     * Durante a troca do secret o header traz mais de um `v1`; basta um conferir.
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
        [$timestamp, $signatures] = self::parseHeader($header);
        if ($timestamp === null) {
            return false;
        }

        $current = $now ?? time();
        if (abs($current - $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Partes que este SDK não conhece são ignoradas.
     *
     * @return array{0: int|null, 1: list<string>}
     */
    private static function parseHeader(string $header): array
    {
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = explode('=', trim($part), 2) + [1 => ''];
            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            }
            if ($key === 'v1') {
                $signatures[] = strtolower($value);
            }
        }

        return [$timestamp, $signatures];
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
