<?php

declare(strict_types=1);

namespace CobreBase;

use CobreBase\Resources\CheckoutSessions;
use CobreBase\Resources\CustomerPortal;
use CobreBase\Resources\Customers;
use CobreBase\Resources\Events;
use CobreBase\Resources\Invoices;
use CobreBase\Resources\MeterEvents;
use CobreBase\Resources\Meters;
use CobreBase\Resources\Payments;
use CobreBase\Resources\Subscriptions;
use CobreBase\Resources\TestClocks;
use CobreBase\Resources\TestHelpers;
use CobreBase\Resources\WebhookEndpoints;

final class CobreBase
{
    public readonly Customers $customers;

    public readonly Subscriptions $subscriptions;

    public readonly Invoices $invoices;

    public readonly Payments $payments;

    public readonly CheckoutSessions $checkoutSessions;

    public readonly CustomerPortal $customerPortal;

    public readonly WebhookEndpoints $webhookEndpoints;

    public readonly Events $events;

    public readonly Meters $meters;

    public readonly MeterEvents $meterEvents;

    public readonly TestHelpers $testHelpers;

    public readonly TestClocks $testClocks;

    /** @param array<string, mixed>|string $apiKeyOrOptions */
    public function __construct(array|string $apiKeyOrOptions)
    {
        $http = new HttpClient($apiKeyOrOptions);
        $this->customers = new Customers($http);
        $this->subscriptions = new Subscriptions($http);
        $this->invoices = new Invoices($http);
        $this->payments = new Payments($http);
        $this->checkoutSessions = new CheckoutSessions($http);
        $this->customerPortal = new CustomerPortal($http);
        $this->webhookEndpoints = new WebhookEndpoints($http);
        $this->events = new Events($http);
        $this->meters = new Meters($http);
        $this->meterEvents = new MeterEvents($http);
        $this->testHelpers = new TestHelpers($http);
        $this->testClocks = new TestClocks($http);
    }
}
