# cobrebase

SDK PHP da [Cobre Base](https://cobrebase.com.br/). PHP 8.2+, namespace `CobreBase`, classe `CobreBase`.

**[Guia PHP](https://cobrebase.com.br/desenvolvedores/sdk/php)** · [Hub dos SDKs](https://cobrebase.com.br/desenvolvedores/sdk)

```bash
composer require cobrebase/cobrebase
```

A chave fica no servidor. `cb_test_` é sandbox, `cb_live_` é produção. Sem `base_url`, o cliente chama `https://api.cobrebase.com.br`. No Compose local use `http://localhost:18000`.

Dinheiro é inteiro em centavos. R$ 10,00 é `1000`.

Todo `POST` envia `Idempotency-Key`. Se você não passar `idempotency_key`, o SDK gera uma por chamada. Rede, HTTP 429 e 5xx repetem com essa mesma chave.

Erros sobem como `CobreBaseError`: `status`, `type`, `apiCode`, `getMessage()`, `param`. O código da API está em `apiCode` porque `Exception::$code` no PHP é int.

## Cliente, assinatura e invoice.paid

```php
<?php

require 'vendor/autoload.php';

use CobreBase\CobreBase;
use CobreBase\Webhook;
use CobreBase\WebhookSignatureError;

$cb = new CobreBase(getenv('COBREBASE_API_KEY') ?: '');

$customer = $cb->customers->create([
    'name' => 'Ada Lovelace',
    'email' => 'ada@example.com',
], ['idempotency_key' => 'criar-ada-1']);

$subscription = $cb->subscriptions->create([
    'customer_id' => $customer['id'],
    'items' => [
        ['price_id' => 'price_...', 'quantity' => 1],
    ],
], ['idempotency_key' => 'criar-sub-ada-1']);

$payload = file_get_contents('php://input');
$header = $_SERVER['HTTP_COBREBASE_SIGNATURE'] ?? null;

try {
    $event = Webhook::constructEvent($payload, $header, getenv('COBREBASE_WEBHOOK_SECRET') ?: '');
} catch (WebhookSignatureError $error) {
    http_response_code(400);
    exit;
}

if ($event['type'] === 'invoice.paid') {
    $invoice = $event['data']['object'];
}
```

`constructEvent` exige o body cru. A assinatura é `t=<unix>,v1=<hex>`, HMAC-SHA256 de `{timestamp}.{body}` com o secret `whsec_`. A tolerância padrão é 5 minutos.

Listas são `{ data, links, meta }`. `foreach ($cb->customers->all() as $customer)` percorre as páginas.

## Checkout com preenchimento automático

Crie o cliente uma vez, guarde o `cus_...` e envie-o como `customer_id`:

```php
$session = $cb->checkoutSessions->create([
    'line_items' => [
        ['price' => 'price_...', 'quantity' => 1],
    ],
    'customer_id' => $customer['id'],
    'coupon' => 'PRO10',
], ['idempotency_key' => 'checkout-acme-42']);

// redirecione para $session['url']
```

`coupon` abre o link com o desconto já aplicado. Nome, e-mail, CPF/CNPJ, telefone e `metadata.address` já cadastrados ficam ocultos. O checkout mostra somente os campos ausentes e o pagamento. Dados faltantes informados são salvos no mesmo cliente sem substituir valores existentes. A URL é uma credencial temporária; não a publique nem envie para analytics. Dados de cartão nunca são preenchidos.

Em desenvolvimento:

```php
$cb = new CobreBase([
    'api_key' => getenv('COBREBASE_API_KEY') ?: '',
    'base_url' => 'http://localhost:18000',
]);
```

## Sandbox

```php
$cb->testHelpers->confirmPayment('pay_...');
$cb->testHelpers->failPayment('pay_...', 'card_declined');
$cb->testHelpers->fixture('invoice.paid', ['method' => 'pix']);

$clock = $cb->testClocks->create(['frozen_time' => 1700000000]);
$advanced = $cb->testClocks->advance($clock['id'], ['frozen_time' => 1700086400]);
if (($advanced['status'] ?? '') === 'advancing') {
    $cb->testClocks->waitUntilReady($clock['id']);
}
```

## Referência

- Guia no site: https://cobrebase.com.br/desenvolvedores/sdk/php
- API: https://api.cobrebase.com.br/docs
- Webhooks: https://api.cobrebase.com.br/docs/webhooks
- CLI: https://cobrebase.com.br/desenvolvedores/cli

## Testes

```bash
cd sdk-php
composer install
composer test
```
