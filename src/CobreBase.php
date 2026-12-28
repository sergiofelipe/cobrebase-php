<?php

declare(strict_types=1);

namespace CobreBase;

use CobreBase\Resources\CheckoutSessions;
use CobreBase\Resources\Coupons;
use CobreBase\Resources\CustomerPortal;
use CobreBase\Resources\Customers;
use CobreBase\Resources\DunningRules;
use CobreBase\Resources\Entitlements;
use CobreBase\Resources\Events;
use CobreBase\Resources\Features;
use CobreBase\Resources\InstallmentPlans;
use CobreBase\Resources\Invoices;
use CobreBase\Resources\MeterEvents;
use CobreBase\Resources\Meters;
use CobreBase\Resources\PaymentMethods;
use CobreBase\Resources\Payments;
use CobreBase\Resources\Prices;
use CobreBase\Resources\Products;
use CobreBase\Resources\Subscriptions;
use CobreBase\Resources\TestClocks;
use CobreBase\Resources\TestHelpers;
use CobreBase\Resources\WebhookEndpoints;

final class CobreBase
{
    public const VERSION = '1.0.0';

    public readonly Customers $customers;

    public readonly PaymentMethods $paymentMethods;

    public readonly Products $products;

    public readonly Prices $prices;

    public readonly Features $features;

    public readonly Entitlements $entitlements;

    public readonly Coupons $coupons;

    public readonly DunningRules $dunningRules;

    public readonly Subscriptions $subscriptions;

    public readonly Invoices $invoices;

    public readonly Payments $payments;

    public readonly InstallmentPlans $installmentPlans;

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
        $this->paymentMethods = new PaymentMethods($http);
        $this->products = new Products($http);
        $this->prices = new Prices($http);
        $this->features = new Features($http);
        $this->entitlements = new Entitlements($http);
        $this->coupons = new Coupons($http);
        $this->dunningRules = new DunningRules($http);
        $this->subscriptions = new Subscriptions($http);
        $this->invoices = new Invoices($http);
        $this->payments = new Payments($http);
        $this->installmentPlans = new InstallmentPlans($http);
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
