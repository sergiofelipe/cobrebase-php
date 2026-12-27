<?php

declare(strict_types=1);

namespace CobreBase\Generated;

/**
 * Catálogo gerado de api/storage/app/openapi-public.json.
 * Não substitui HttpClient, CobreBaseError nem Webhook.
 */
final class OperationCatalog
{
    /** @return list<array{method: string, path: string, operationId: string}> */
    public static function operations(): array
    {
        return [
        ['method' => 'GET', 'path' => '/v1/customers', 'operationId' => 'customers.index'],
        ['method' => 'POST', 'path' => '/v1/customers', 'operationId' => 'customers.store'],
        ['method' => 'GET', 'path' => '/v1/customers/{id}', 'operationId' => 'customers.show'],
        ['method' => 'PATCH', 'path' => '/v1/customers/{id}', 'operationId' => 'customers.update'],
        ['method' => 'GET', 'path' => '/v1/customers/{customerId}/payment-methods', 'operationId' => 'paymentMethods.index'],
        ['method' => 'POST', 'path' => '/v1/customers/{customerId}/payment-methods', 'operationId' => 'paymentMethods.store'],
        ['method' => 'POST', 'path' => '/v1/customers/{customerId}/payment-methods/{id}/default', 'operationId' => 'paymentMethods.setDefault'],
        ['method' => 'DELETE', 'path' => '/v1/customers/{customerId}/payment-methods/{id}', 'operationId' => 'paymentMethods.destroy'],
        ['method' => 'GET', 'path' => '/v1/subscriptions', 'operationId' => 'subscriptions.index'],
        ['method' => 'POST', 'path' => '/v1/subscriptions', 'operationId' => 'subscriptions.store'],
        ['method' => 'POST', 'path' => '/v1/subscriptions/{id}/trial', 'operationId' => 'subscriptions.extendTrial'],
        ['method' => 'POST', 'path' => '/v1/subscriptions/{id}/items', 'operationId' => 'subscriptionItems.store'],
        ['method' => 'PATCH', 'path' => '/v1/subscription-items/{id}', 'operationId' => 'subscriptionItems.update'],
        ['method' => 'DELETE', 'path' => '/v1/subscription-items/{id}', 'operationId' => 'subscriptionItems.destroy'],
        ['method' => 'GET', 'path' => '/v1/subscriptions/{id}', 'operationId' => 'subscriptions.show'],
        ['method' => 'PATCH', 'path' => '/v1/subscriptions/{id}', 'operationId' => 'subscriptions.update'],
        ['method' => 'GET', 'path' => '/v1/invoices', 'operationId' => 'invoices.index'],
        ['method' => 'POST', 'path' => '/v1/invoices', 'operationId' => 'invoices.store'],
        ['method' => 'POST', 'path' => '/v1/invoices/{id}/charge', 'operationId' => 'invoices.charge'],
        ['method' => 'POST', 'path' => '/v1/subscriptions/{id}/invoices', 'operationId' => 'subscriptions.issueInvoice'],
        ['method' => 'GET', 'path' => '/v1/invoices/{id}', 'operationId' => 'invoices.show'],
        ['method' => 'GET', 'path' => '/v1/installment-plans', 'operationId' => 'installmentPlans.index'],
        ['method' => 'POST', 'path' => '/v1/installment-plans', 'operationId' => 'installmentPlans.store'],
        ['method' => 'GET', 'path' => '/v1/installment-plans/{id}', 'operationId' => 'installmentPlans.show'],
        ['method' => 'POST', 'path' => '/v1/installment-plans/{id}/cancel', 'operationId' => 'installmentPlans.cancel'],
        ['method' => 'GET', 'path' => '/v1/payments', 'operationId' => 'payments.index'],
        ['method' => 'GET', 'path' => '/v1/payments/{id}', 'operationId' => 'payments.show'],
        ['method' => 'POST', 'path' => '/v1/payments/{id}/refund', 'operationId' => 'payments.refund'],
        ['method' => 'GET', 'path' => '/v1/products', 'operationId' => 'products.index'],
        ['method' => 'GET', 'path' => '/v1/products/{id}', 'operationId' => 'products.show'],
        ['method' => 'GET', 'path' => '/v1/prices', 'operationId' => 'prices.index'],
        ['method' => 'GET', 'path' => '/v1/prices/{id}', 'operationId' => 'prices.show'],
        ['method' => 'GET', 'path' => '/v1/meters', 'operationId' => 'meters.index'],
        ['method' => 'POST', 'path' => '/v1/meter-events', 'operationId' => 'meterEvents.store'],
        ['method' => 'POST', 'path' => '/v1/checkout-sessions', 'operationId' => 'checkout.sessions.create'],
        ['method' => 'GET', 'path' => '/v1/checkout-sessions/{id}', 'operationId' => 'checkout.sessions.retrieve'],
        ['method' => 'GET', 'path' => '/v1/webhook-endpoints', 'operationId' => 'webhookEndpoints.index'],
        ['method' => 'POST', 'path' => '/v1/webhook-endpoints', 'operationId' => 'webhookEndpoints.store'],
        ['method' => 'GET', 'path' => '/v1/webhook-endpoints/{id}', 'operationId' => 'webhookEndpoints.show'],
        ['method' => 'PATCH', 'path' => '/v1/webhook-endpoints/{id}', 'operationId' => 'webhookEndpoints.update'],
        ['method' => 'DELETE', 'path' => '/v1/webhook-endpoints/{id}', 'operationId' => 'webhookEndpoints.destroy'],
        ['method' => 'POST', 'path' => '/v1/webhook-endpoints/{id}/deliveries/{delivery}/resend', 'operationId' => 'webhookEndpoints.resend'],
        ['method' => 'GET', 'path' => '/v1/events', 'operationId' => 'events.index'],
        ['method' => 'GET', 'path' => '/v1/events/{id}', 'operationId' => 'events.show'],
        ['method' => 'POST', 'path' => '/v1/customer-portal/sessions', 'operationId' => 'customerPortal.sessions.create'],
        ];
    }
}
