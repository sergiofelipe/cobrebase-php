<?php

declare(strict_types=1);

namespace CobreBase\Tests;

use CobreBase\CobreBase;
use PHPUnit\Framework\TestCase;

final class ResourcesTest extends TestCase
{
    public function testInvoiceCreateSendsTheBodyAsWrittenAndCancelSetsStatus(): void
    {
        $bodies = [];
        $cb = $this->client(function (string $method, string $url, array $headers, ?string $body) use (&$bodies): array {
            $bodies[] = ['method' => $method, 'url' => $url, 'body' => $body === null ? null : json_decode($body, true)];
            if (str_contains($url, '/invoices')) {
                return ['status' => 201, 'body' => '{"id":"inv_1","object":"invoice","customer_id":"cus_1","total":15000}'];
            }

            return ['status' => 200, 'body' => '{"id":"sub_1","object":"subscription","status":"canceled"}'];
        });

        $invoice = $cb->invoices->create([
            'customer_id' => 'cus_1',
            'items' => [['description' => 'Setup', 'quantity' => 1, 'unit_amount' => 15000]],
            'due_date' => '2026-10-10',
            'payment_method' => 'pix',
            'dunning_rule_id' => 'dunnrule_1',
            'late_fees' => ['fine_percent' => 2],
        ], ['idempotency_key' => 'inv-1']);

        $this->assertSame('inv_1', $invoice['id']);
        $this->assertSame(15000, $invoice['total']);
        $this->assertSame('cus_1', $bodies[0]['body']['customer_id']);
        $this->assertSame(15000, $bodies[0]['body']['items'][0]['unit_amount']);
        $this->assertSame('dunnrule_1', $bodies[0]['body']['dunning_rule_id']);
        $this->assertSame(2, $bodies[0]['body']['late_fees']['fine_percent']);

        $canceled = $cb->subscriptions->cancel('sub_1');
        $this->assertSame('canceled', $canceled['status']);
        $this->assertSame('PATCH', $bodies[1]['method']);
        $this->assertSame(['status' => 'canceled'], $bodies[1]['body']);
        $this->assertSame('http://api.test/v1/subscriptions/sub_1', $bodies[1]['url']);
    }

    public function testCheckoutAndTestClock(): void
    {
        $cb = $this->client(function (string $method, string $url): array {
            if (str_contains($url, '/checkout-sessions')) {
                return ['status' => 201, 'body' => json_encode([
                    'id' => 'cs_1',
                    'customer_id' => 'cus_1',
                    'url' => 'https://pay.example/cs_1',
                    'status' => 'open',
                    'mode' => 'subscription',
                    'line_items' => [['price' => 'price_1', 'quantity' => 1]],
                    'success_url' => 'https://app.example/ok',
                ], JSON_THROW_ON_ERROR)];
            }

            return ['status' => 200, 'body' => json_encode([
                'id' => 'clock_1',
                'status' => 'advancing',
                'frozen_time' => '2026-01-01T00:00:00Z',
            ], JSON_THROW_ON_ERROR)];
        });

        $session = $cb->checkoutSessions->create([
            'mode' => 'subscription',
            'line_items' => [['price' => 'price_1', 'quantity' => 1]],
            'success_url' => 'https://app.example/ok',
        ]);
        $this->assertSame('cus_1', $session['customer_id']);
        $this->assertSame('price_1', $session['line_items'][0]['price']);
        $this->assertSame('https://app.example/ok', $session['success_url']);

        $clock = $cb->testClocks->retrieve('clock_1');
        $this->assertSame('advancing', $clock['status']);
        $this->assertSame('2026-01-01T00:00:00Z', $clock['frozen_time']);
    }

    public function testCheckoutSessionKeepsMetadata(): void
    {
        $cb = $this->client(function (): array {
            return ['status' => 201, 'body' => json_encode([
                'id' => 'cs_2',
                'customer_id' => 'cus_2',
                'url' => 'https://pay.example/cs_2',
                'status' => 'open',
                'mode' => 'payment',
                'line_items' => [['price' => 'price_2', 'quantity' => 2]],
                'success_url' => 'https://app.example/ok',
                'metadata' => ['store_id' => 'loja_1'],
            ], JSON_THROW_ON_ERROR)];
        });

        $session = $cb->checkoutSessions->create([
            'mode' => 'payment',
            'line_items' => [['price' => 'price_2', 'quantity' => 2]],
        ]);
        $this->assertSame('cus_2', $session['customer_id']);
        $this->assertSame(['store_id' => 'loja_1'], $session['metadata']);
        $this->assertSame(2, $session['line_items'][0]['quantity']);
    }

    public function testAutoPagingWalksPagesFromOne(): void
    {
        $pages = [];
        $cb = $this->client(function (string $method, string $url) use (&$pages): array {
            $pages[] = $url;
            $page = str_contains($url, 'page=2') ? 2 : 1;
            $id = $page === 1 ? 'cus_1' : 'cus_2';

            return ['status' => 200, 'body' => json_encode([
                'data' => [['id' => $id, 'object' => 'customer']],
                'links' => ['first' => null, 'last' => null, 'prev' => null, 'next' => null],
                'meta' => ['current_page' => $page, 'last_page' => 2, 'per_page' => 1, 'total' => 2, 'from' => $page, 'to' => $page],
            ], JSON_THROW_ON_ERROR)];
        });

        $ids = [];
        foreach ($cb->customers->all(['limit' => 1]) as $customer) {
            $ids[] = $customer['id'];
        }
        $this->assertSame(['cus_1', 'cus_2'], $ids);
        $this->assertCount(2, $pages);
    }

    public function testHelpersPostTheContractPaths(): void
    {
        $calls = [];
        $cb = $this->client(function (string $method, string $url, array $headers, ?string $body) use (&$calls): array {
            $calls[] = [$method, $url, $body];

            return ['status' => 200, 'body' => '{"id":"pay_1","object":"payment"}'];
        });

        $cb->testHelpers->confirmPayment('pay_1');
        $cb->testHelpers->failPayment('pay_1', 'card_declined');
        $cb->testHelpers->expirePayment('pay_1');
        $cb->testHelpers->payLate('pay_1', 4);
        $cb->testHelpers->fixture('invoice.paid', ['method' => 'pix']);
        $cb->webhookEndpoints->resend('wh_1', 'whd_1');

        $this->assertSame('http://api.test/v1/test_helpers/payments/pay_1/confirm', $calls[0][1]);
        $this->assertSame('{"code":"card_declined"}', $calls[1][2]);
        $this->assertStringContainsString('/expire', $calls[2][1]);
        $this->assertSame('{"days_late":4}', $calls[3][2]);
        $this->assertSame('http://api.test/v1/test_helpers/fixtures/invoice.paid', $calls[4][1]);
        $this->assertSame('http://api.test/v1/webhook-endpoints/wh_1/deliveries/whd_1/resend', $calls[5][1]);
    }

    public function testKeepsEveryField(): void
    {
        $coupon = [
            'id' => 'coup_1', 'code' => 'PRO10', 'type' => 'percent', 'value' => 10, 'duration_in_months' => null,
            'redeemed_count' => 1, 'product_ids' => ['prod_1'], 'metadata' => ['lojaId' => 1], 'campo_novo' => true,
        ];
        $cb = $this->client(fn (): array => ['status' => 200, 'body' => json_encode($coupon)]);
        $this->assertSame($coupon, $cb->coupons->retrieve('coup_1'));
    }

    public function testCreditPageCarriesTheBalance(): void
    {
        $cb = $this->client(fn (): array => ['status' => 200, 'body' => json_encode([
            'data' => [['id' => 'cle_1', 'amount' => 5000]],
            'links' => [], 'meta' => ['current_page' => 1, 'last_page' => 1], 'balance' => 5000,
        ])]);
        $this->assertSame(['balance' => 5000], $cb->customers->listCredits('cus_1')->extra);
    }

    /** @param callable $handler */
    private function client(callable $handler): CobreBase
    {
        return new CobreBase([
            'api_key' => 'cb_test_secret',
            'base_url' => 'http://api.test',
            'max_attempts' => 2,
            'sleeper' => static function (): void {},
            'handler' => $handler,
        ]);
    }
}
