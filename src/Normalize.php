<?php

declare(strict_types=1);

namespace CobreBase;

/**
 * Pedidos mistos e respostas camelCase, no mesmo recorte de sdk/src/normalize.ts.
 * Se a resposta já vier snake_case, ela ganha do camelCase.
 */
final class Normalize
{
    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public static function subscriptionUpdateBody(array $params): array
    {
        $body = [];
        foreach (['status', 'metadata', 'canceled_at', 'payment_method_id', 'dunning_rule_id', 'coupon_id', 'issue_days_before_due'] as $key) {
            if (array_key_exists($key, $params)) {
                $body[$key] = $params[$key];
            }
        }
        if (array_key_exists('split', $params)) {
            $body['split'] = self::splitToApi($params['split']);
        }
        if (array_key_exists('late_fees', $params)) {
            $body['late_fees'] = self::lateFeesToApi($params['late_fees']);
        }

        return $body;
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed> */
    public static function invoiceCreateBody(array $params): array
    {
        $items = [];
        foreach ($params['items'] ?? [] as $item) {
            $items[] = [
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_amount' => $item['unit_amount'],
            ];
        }
        $body = [
            'customer_id' => $params['customer_id'],
            'items' => $items,
        ];
        foreach (['due_at', 'payment_method', 'status'] as $key) {
            if (array_key_exists($key, $params)) {
                $body[$key] = $params[$key];
            }
        }
        if (isset($params['accepted_payment_methods']) && is_array($params['accepted_payment_methods'])) {
            $body['acceptedPaymentMethods'] = array_values($params['accepted_payment_methods']);
        }
        if (array_key_exists('dunning_rule_id', $params)) {
            $body['dunningRuleId'] = $params['dunning_rule_id'];
        }
        if (array_key_exists('coupon_id', $params)) {
            $body['couponId'] = $params['coupon_id'];
        }
        if (array_key_exists('late_fees', $params)) {
            $body['lateFees'] = self::lateFeesToApi($params['late_fees']);
        }
        if (array_key_exists('issue_days_before_due', $params)) {
            $body['issueDaysBeforeDue'] = $params['issue_days_before_due'];
        }
        if (array_key_exists('split', $params)) {
            $body['split'] = self::splitToApi($params['split']);
        }

        return $body;
    }

    /** @param array<string, mixed> $raw
     * @return array<string, mixed> */
    public static function checkoutSessionFromApi(array $raw): array
    {
        $lineItems = self::pick($raw, 'line_items', 'lineItems');
        $mapped = [];
        if (is_array($lineItems)) {
            foreach ($lineItems as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $mapped[] = [
                    'price' => self::str($item['price'] ?? null),
                    'quantity' => self::num($item['quantity'] ?? null),
                ];
            }
        }
        $collection = self::pick($raw, 'payment_method_collection', 'paymentMethodCollection');

        return [
            'id' => self::str(self::pick($raw, 'id', 'id')),
            'organization_id' => self::str(self::pick($raw, 'organization_id', 'organizationId')),
            'environment' => self::str(self::pick($raw, 'environment', 'environment')),
            'checkout_page_id' => self::nullableString(self::pick($raw, 'checkout_page_id', 'checkoutPageId')),
            'slug' => self::str(self::pick($raw, 'slug', 'slug')),
            'status' => self::str(self::pick($raw, 'status', 'status')),
            'mode' => self::str(self::pick($raw, 'mode', 'mode')),
            'price_ids' => self::stringList(self::pick($raw, 'price_ids', 'priceIds')) ?? [],
            'line_items' => $mapped,
            'trial_period_days' => self::nullableInt(self::pick($raw, 'trial_period_days', 'trialPeriodDays')),
            'require_payment_method' => (bool) self::pick($raw, 'require_payment_method', 'requirePaymentMethod'),
            'payment_method_collection' => $collection === 'if_required' ? 'if_required' : 'always',
            'payment_method_types' => self::stringList(self::pick($raw, 'payment_method_types', 'paymentMethodTypes')),
            'installments_enabled' => (bool) self::pick($raw, 'installments_enabled', 'installmentsEnabled'),
            'max_installments' => self::num(self::pick($raw, 'max_installments', 'maxInstallments')),
            'pass_installment_interest' => (bool) self::pick($raw, 'pass_installment_interest', 'passInstallmentInterest'),
            'installment_interest_percent' => (float) (self::pick($raw, 'installment_interest_percent', 'installmentInterestPercent') ?? 0),
            'customer_id' => self::nullableString(self::pick($raw, 'customer_id', 'customerId')),
            'success_url' => self::nullableString(self::pick($raw, 'success_url', 'successUrl')),
            'error_url' => self::nullableString(self::pick($raw, 'error_url', 'errorUrl')),
            'url' => self::str(self::pick($raw, 'url', 'url')),
            'metadata' => is_array($raw['metadata'] ?? null) ? $raw['metadata'] : [],
            'expires_at' => self::nullableString(self::pick($raw, 'expires_at', 'expiresAt')),
            'created_at' => self::nullableString(self::pick($raw, 'created_at', 'createdAt')),
        ];
    }

    /** @param array<string, mixed> $raw
     * @return array<string, mixed> */
    public static function portalSessionFromApi(array $raw): array
    {
        return [
            'id' => self::str(self::pick($raw, 'id', 'id')),
            'organization_id' => self::str(self::pick($raw, 'organization_id', 'organizationId')),
            'environment' => self::str(self::pick($raw, 'environment', 'environment')),
            'customer_id' => self::str(self::pick($raw, 'customer_id', 'customerId')),
            'url' => self::str(self::pick($raw, 'url', 'url')),
            'return_url' => self::nullableString(self::pick($raw, 'return_url', 'returnUrl')),
            'expires_at' => self::nullableString(self::pick($raw, 'expires_at', 'expiresAt')),
        ];
    }

    /** @param array<string, mixed> $raw
     * @return array<string, mixed> */
    public static function webhookEndpointFromApi(array $raw): array
    {
        $endpoint = [
            'id' => self::str(self::pick($raw, 'id', 'id')),
            'organization_id' => self::str(self::pick($raw, 'organization_id', 'organizationId')),
            'environment' => self::str(self::pick($raw, 'environment', 'environment')),
            'url' => self::str(self::pick($raw, 'url', 'url')),
            'events' => self::stringList(self::pick($raw, 'events', 'events')) ?? [],
            'status' => self::str(self::pick($raw, 'status', 'status')),
            'secret_masked' => self::str(self::pick($raw, 'secret_masked', 'secretMasked')),
            'created_at' => self::nullableString(self::pick($raw, 'created_at', 'createdAt')),
        ];
        $secret = self::pick($raw, 'secret', 'secret');
        if (is_string($secret)) {
            $endpoint['secret'] = $secret;
        }
        $deliveries = $raw['deliveries'] ?? null;
        if (is_array($deliveries) && isset($deliveries['data']) && is_array($deliveries['data'])) {
            $endpoint['deliveries'] = self::mapPage($deliveries, [self::class, 'webhookDeliveryFromApi']);
        }

        return $endpoint;
    }

    /** @param array<string, mixed> $raw
     * @return array<string, mixed> */
    public static function webhookDeliveryFromApi(array $raw): array
    {
        $headers = self::pick($raw, 'request_headers', 'requestHeaders');

        return [
            'id' => self::str(self::pick($raw, 'id', 'id')),
            'endpoint_id' => self::str(self::pick($raw, 'endpoint_id', 'endpointId')),
            'event_type' => self::str(self::pick($raw, 'event_type', 'eventType')),
            'http_status' => self::num(self::pick($raw, 'http_status', 'httpStatus')),
            'attempt' => self::num(self::pick($raw, 'attempt', 'attempt')),
            'duration_ms' => self::num(self::pick($raw, 'duration_ms', 'durationMs')),
            'created_at' => self::nullableString(self::pick($raw, 'created_at', 'createdAt')),
            'request_headers' => is_array($headers) ? $headers : [],
            'request_body' => self::pick($raw, 'request_body', 'requestBody'),
            'response_body' => is_string(self::pick($raw, 'response_body', 'responseBody')) ? self::pick($raw, 'response_body', 'responseBody') : '',
        ];
    }

    /** @param array<string, mixed> $raw
     * @return array<string, mixed> */
    public static function meterFromApi(array $raw): array
    {
        return [
            'id' => self::str(self::pick($raw, 'id', 'id')),
            'organization_id' => self::str(self::pick($raw, 'organization_id', 'organizationId')),
            'environment' => self::str(self::pick($raw, 'environment', 'environment')),
            'name' => self::str(self::pick($raw, 'name', 'name')),
            'code' => self::str(self::pick($raw, 'code', 'code')),
            'unit' => self::str(self::pick($raw, 'unit', 'unit')),
            'aggregation' => self::str(self::pick($raw, 'aggregation', 'aggregation')),
            'reset' => self::str(self::pick($raw, 'reset', 'reset')),
            'created_at' => self::nullableString(self::pick($raw, 'created_at', 'createdAt')),
        ];
    }

    /** @param array<string, mixed> $raw
     * @return array<string, mixed> */
    public static function meterEventFromApi(array $raw): array
    {
        return [
            'id' => self::str(self::pick($raw, 'id', 'id')),
            'organization_id' => self::str(self::pick($raw, 'organization_id', 'organizationId')),
            'environment' => self::str(self::pick($raw, 'environment', 'environment')),
            'event_id' => self::str(self::pick($raw, 'event_id', 'eventId')),
            'meter_id' => self::str(self::pick($raw, 'meter_id', 'meterId')),
            'customer_id' => self::str(self::pick($raw, 'customer_id', 'customerId')),
            'value' => self::num(self::pick($raw, 'value', 'value')),
            'timestamp' => self::nullableString(self::pick($raw, 'timestamp', 'timestamp')),
            'source' => self::nullableString(self::pick($raw, 'source', 'source')),
            'status' => self::str(self::pick($raw, 'status', 'status')),
        ];
    }

    /** @param array<string, mixed> $raw
     * @return array<string, mixed> */
    public static function testClockFromApi(array $raw): array
    {
        $clock = [
            'id' => self::str(self::pick($raw, 'id', 'id')),
            'status' => self::str(self::pick($raw, 'status', 'status')),
            'frozen_time' => self::nullableString(self::pick($raw, 'frozen_time', 'frozenTime')),
        ];
        if (self::has($raw, 'name', 'name')) {
            $clock['name'] = self::nullableString(self::pick($raw, 'name', 'name'));
        }

        return $clock;
    }

    /**
     * @param array<string, mixed> $page
     * @param callable(array<string, mixed>): mixed $map
     * @return array{data: list<mixed>, links: array<string, ?string>, meta: array<string, mixed>}
     */
    public static function mapPage(array $page, callable $map): array
    {
        $wrapped = Page::fromApi($page, static function (): never {
            throw new \LogicException('Página aninhada não pagina sozinha.');
        }, $map);

        return [
            'data' => $wrapped->data,
            'links' => $wrapped->links,
            'meta' => $wrapped->meta,
        ];
    }

    public static function splitToApi(mixed $split): mixed
    {
        if ($split === null) {
            return null;
        }
        $rows = [];
        foreach ($split as $row) {
            $item = ['walletId' => $row['wallet_id']];
            if (array_key_exists('fixed_value', $row)) {
                $item['fixedValue'] = $row['fixed_value'];
            }
            if (array_key_exists('percentual_value', $row)) {
                $item['percentualValue'] = $row['percentual_value'];
            }
            if (array_key_exists('description', $row)) {
                $item['description'] = $row['description'];
            }
            $rows[] = $item;
        }

        return $rows;
    }

    public static function lateFeesToApi(mixed $fees): mixed
    {
        if ($fees === null) {
            return null;
        }
        $body = [];
        if (array_key_exists('enabled', $fees)) {
            $body['enabled'] = $fees['enabled'];
        }
        if (array_key_exists('fine_percent', $fees)) {
            $body['finePercent'] = $fees['fine_percent'];
        }
        if (array_key_exists('interest_monthly_percent', $fees)) {
            $body['interestMonthlyPercent'] = $fees['interest_monthly_percent'];
        }

        return $body;
    }

    /** @param array<string, mixed> $raw */
    private static function pick(array $raw, string $snake, string $camel): mixed
    {
        if (array_key_exists($snake, $raw)) {
            return $raw[$snake];
        }
        if (array_key_exists($camel, $raw)) {
            return $raw[$camel];
        }

        return null;
    }

    /** @param array<string, mixed> $raw */
    private static function has(array $raw, string $snake, string $camel): bool
    {
        return array_key_exists($snake, $raw) || array_key_exists($camel, $raw);
    }

    private static function str(mixed $value): string
    {
        return $value === null ? '' : (string) $value;
    }

    private static function num(mixed $value): int|float
    {
        return is_int($value) || is_float($value) ? $value : (float) ($value ?? 0);
    }

    private static function nullableInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /** @return list<string>|null */
    private static function stringList(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }
        $items = [];
        foreach ($value as $item) {
            $items[] = (string) $item;
        }

        return $items;
    }
}
