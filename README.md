# MainMoney PHP SDK

[![Packagist](https://img.shields.io/packagist/v/mainmoney/mm-aggr-php-sdk)](https://packagist.org/packages/mainmoney/mm-aggr-php-sdk) [![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

PHP client for the MainMoney aggregator merchant API. Install this package in
your PHP application (Laravel, Symfony, WordPress, WooCommerce, or plain PHP).

WordPress and WooCommerce plugins from MainMoney use this SDK on the server.
Browser checkout uses the [JS/TS frontend SDK](https://github.com/MainMoney-Inc/mm_aggr_js_sdk) and still requires this (or another) backend SDK.

## Requirements

- PHP 8.2 or later (8.4 or 8.5 recommended)
- Composer
- A merchant application on MM Aggregator

## Install

```bash
composer require mainmoney/mm-aggr-php-sdk
```

## Quick start

```php
use MainMoney\Aggregator\Client;

$client = new Client(
    clientId: getenv('MM_CLIENT_ID'),
    secret: getenv('MM_API_SECRET'),
    test: true, // https://testaggregator.mainmoney.net — omit for production
);

$deposit = $client->deposits->create(
    [
        'provider_code' => 'VODACOM_MPESA_COD',
        'reference' => 'ORDER-123',
        'amount' => '100.00',
        'currency' => 'USD',
        'customer_phone' => '243820000000',
    ],
    idempotencyKey: 'ORDER-123',
);
```

Defaults: production `https://aggregator.mainmoney.net/api/v1/`, test
`https://testaggregator.mainmoney.net/api/v1/`. Pass `baseUri` only to override.
Configure credentials from your environment. Merchant API docs:
`/api/v1/docs/merchants/` on the aggregator host.

Exchange `client_id` and `secret` for a Bearer access token is handled by the
SDK. There is no `X-API-KEY` header. Resend the same `reference` and
`Idempotency-Key` only when retrying the *same* create (same body). When the body
changes (new phone number, new currency) use a new `Idempotency-Key`; after a
failed deposit also use a new `reference`, because a failed one stays reserved.
Derive the key from your checkout session, not from the cart or order. Amounts are
decimal strings; do not mix currencies.

## Payment links

Create a hosted payment page and send the returned `url` to your customer
(API key scope `PAYMENT_LINK`):

```php
$link = $client->paymentLinks->create([
    'merchant_reference' => 'INV-1042', // yours, mandatory
    'amount' => '25.00',
    'currency' => 'USD',
    'expires_at' => '2026-12-31T23:59:59Z', // optional
    'single_use' => true,                    // optional, default true
    'redirect_url' => 'https://shop.example/thanks', // optional
], idempotencyKey: 'invoice-1042-link');

$link['url'];                                  // customer pays here
$client->paymentLinks->list(['status' => 'ACTIVE']);
$client->paymentLinks->get($link['id']);
$client->paymentLinks->cancel($link['id']);    // ACTIVE links only
```

A link has two references: `reference` (`PL...`) is MainMoney's internal one, `merchant_reference` is yours and
must not already be used by one of your payment links or deposits. For a reusable link (donations, a generic card
link) do not create one per request:

```php
$donate = $client->paymentLinks->getOrCreate([
    'merchant_reference' => 'DONATE', 'amount_mode' => 'free', 'currency' => 'USD', 'single_use' => false,
]);
$session = $client->paymentLinks->createSession($donate['id'], [
    'title' => 'Order 42', 'merchant_reference' => 'ORD-42', 'amount' => '30.00', // this payer only, 24 hours
]);
```

Pass `merchantAccount: $sellerId` to any method to act on behalf of a seller.
Errors 400 (invalid) and 409 (conflict) throw `ApiException`. Full guide:
[docs/payment-links.md](docs/payment-links.md).

## More guides

Per-flow guides (authentication, countries and providers, customer lookup, fees and
pricing, deposits, payouts, remittances, refunds, status, webhooks, idempotency,
MainMoney Rails sellers/KYB/transfers, wallets and reports, errors, browser checkout
backend) are listed in [docs/README.md](docs/README.md).

Platforms acting for sellers: `$client->sellers`, `$client->transfers`, and the
optional `merchantAccount` argument on deposits, payouts, refunds, remittances,
status, wallets, transactions and reports ([docs/rails.md](docs/rails.md)).

Verify inbound webhooks with `$client->webhooks->verify($rawBody, $signature, $secret)`.

Do not send merchant API keys to the browser.

## License

Copyright (c) 2026 MainMoney SARL. Licensed under the MIT License. See [LICENSE](LICENSE).

## Examples

A runnable Laravel mini-shop lives in [examples/laravel](examples/laravel).
Pair it with a
[JS/TS frontend example](https://github.com/MainMoney-Inc/mm_aggr_js_sdk/tree/main/examples).

Want to contribute? See [CONTRIBUTING.md](CONTRIBUTING.md).
