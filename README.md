# cobrebase

SDK PHP da [Cobre Base](https://cobrebase.com.br/). PHP 8.2+, namespace `CobreBase`, classe `CobreBase`.

**[Guia PHP](https://cobrebase.com.br/desenvolvedores/sdk/php)** · [Hub dos SDKs](https://cobrebase.com.br/desenvolvedores/sdk)

```bash
composer require cobrebase/cobrebase
```

A chave fica no servidor. `cb_test_` é sandbox, `cb_live_` é produção. Sem `base_url`, o cliente chama `https://api.cobrebase.com.br`.

Dinheiro é inteiro em centavos. R$ 10,00 é `1000`.

Todo `POST` envia `Idempotency-Key`. Se você não passar `idempotency_key`, o SDK gera uma por chamada. Rede, HTTP 429, 5xx e o 409 `idempotency_in_progress` repetem com essa mesma chave.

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

`constructEvent` exige o body cru. A assinatura é `t=<unix>,v1=<hex>`, HMAC-SHA256 de `{timestamp}.{body}` com o secret `whsec_`. A tolerância padrão é 5 minutos. Os tipos de evento estão em `Webhook::EVENT_TYPES`.

O mesmo evento pode chegar mais de uma vez, e fora de ordem. Guarde o `id` do evento: ele se repete na reentrega e cresce na ordem em que os eventos aconteceram. Se já tratou um `id` maior do mesmo objeto, ignore o menor.

Para trocar o secret sem perder entregas, use `$cb->webhookEndpoints->rotateSecret($id, ['overlap_hours' => 24])`. Nesse prazo as entregas saem assinadas com os dois, e `constructEvent` aceita qualquer um.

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

## O que cobre

Todo `list` tem um par que percorre as páginas: `all`, `allCredits` e `allRedemptions`.

| Recurso | Métodos |
|---|---|
| `customers` | `list`, `retrieve`, `create`, `update`, `listCredits`, `createCredit` |
| `paymentMethods` | `list`, `create`, `setDefault`, `delete` |
| `products`, `prices`, `features` | `list`, `retrieve`, `create`, `update`, `delete` |
| `entitlements` | `list`, `create`, `delete`, `forCustomer`, `forSubscription` |
| `coupons` | `list`, `retrieve`, `create`, `update`, `delete`, `validate`, `listRedemptions` |
| `dunningRules` | `list`, `retrieve`, `create`, `update`, `delete`, `createStep`, `updateStep`, `deleteStep` |
| `subscriptions` | `list`, `retrieve`, `create`, `update`, `cancel`, `extendTrial`, `issueInvoice`, `createItem`, `updateItem`, `deleteItem` |
| `invoices` | `list`, `retrieve`, `create`, `update`, `replaceItems`, `adjust`, `charge`, `markPaid`, `void`, `remind`, `runDunning` |
| `payments` | `list`, `retrieve`, `refund` |
| `installmentPlans` | `list`, `retrieve`, `create`, `update`, `send`, `cancel` |
| `checkoutSessions` | `list`, `retrieve`, `create`, `expire` |
| `customerPortal` | `createSession` |
| `webhookEndpoints` | `list`, `retrieve`, `create`, `update`, `delete`, `rotateSecret`, `resend`, `resendMany`, `resendFailed` |
| `events` | `list`, `retrieve` |
| `meters` | `list`, `retrieve`, `create`, `update` |
| `meterEvents` | `list`, `create` |
| `testHelpers` | `confirmPayment`, `failPayment`, `expirePayment`, `payLate`, `fixture` |
| `testClocks` | `create`, `retrieve`, `advance`, `waitUntilReady` |

Cada método traz na documentação os campos obrigatórios e opcionais. Os créditos do cliente trazem o saldo em `$page->extra['balance']`.

## Regras da versão 1

- A resposta vem sem envelope, completa e só em snake_case. O conteúdo de `metadata` volta como foi gravado.
- Campo ou filtro que não existe é recusado com 422 e código `unknown_parameter`.
- `metadata` soma ao que já existe. Mande `null` em uma chave para apagá-la.
- Todo `delete` devolve o objeto com `deleted` verdadeiro.
- Fatura de valor zero é quitada na hora: `charge` devolve a própria fatura, e não um pagamento. Confira `object`.

A partir da 1.0, métodos e nomes não mudam sem uma versão 2. Campo novo pode aparecer na resposta e chega sem atualizar o pacote.

## Referência

- Guia no site: https://cobrebase.com.br/desenvolvedores/sdk/php
- API: https://api.cobrebase.com.br/docs
- Webhooks: https://api.cobrebase.com.br/docs/webhooks
- CLI: https://cobrebase.com.br/desenvolvedores/cli
