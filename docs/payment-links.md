# Payment links

A payment link is a hosted payment page. You create a link for a fixed amount
and currency, send the returned `url` to your customer (email, chat, QR code),
and the customer pays there with a card or mobile money. You do not need to
build a checkout.

Requirements: the API key must have the `PAYMENT_LINK` scope. The pinned contract lists only `X-Merchant-Account` as an optional header on these endpoints (no `Idempotency-Key`).

```php
use MainMoney\Aggregator\Client;

$client = new Client(clientId: getenv('MM_CLIENT_ID'), secret: getenv('MM_API_SECRET'), test: true);
```

## Create

```php
$link = $client->paymentLinks->create(
    [
        'merchant_reference' => 'INV-1042', // required, your reference (max 100)
        'amount' => '25.00',            // required, decimal string
        'currency' => 'USD',            // required, 3 letters
        'title' => 'Invoice 1042',      // optional (max 140)
        'description' => 'Consulting',  // optional (max 2000)
        'methods' => ['card', 'mobile_money'], // optional; empty = every method available to you
        'expires_at' => '2026-12-31T23:59:59Z', // optional ISO-8601
        'single_use' => true,           // optional, default true
        'redirect_url' => 'https://shop.example/thanks', // optional
        'customer_name' => 'Jane Doe',  // optional
        'customer_email' => 'jane@example.com',
        'customer_phone' => '243820000000',
        'metadata' => ['order_id' => 1042],
    ],
    idempotencyKey: 'invoice-1042-link',
);

$link['url'];    // public URL the customer pays at
$link['id'];     // use with get() / cancel()
$link['status']; // ACTIVE, PAID, EXPIRED or CANCELLED
```

Fields `merchant_reference`, `amount` and `currency` are required (no `amount` for a free-amount link). The amount comes only
from the link, never from the customer. Do not mix currencies.

## Returning the customer to your site (`redirect_url`)

Set `redirect_url` (public `https` URL, max 500 characters) and the hosted page offers a way back to your site in every outcome:

- **Paid:** the page returns the customer automatically after a few seconds.
- **Still pending after a long wait, or failed:** the page shows a **Return to merchant** button next to *Check again* / *Try again* (never automatic).

The page appends `status` (`success`, `pending` or `failed`), `reference` (the payment reference) and `attempt_id` to your URL; parameters already in it are kept.

> **Never trust the status in the redirect.** The query string is informational only: the customer controls the browser and can edit or replay it, and may come back while the payment is still pending. Never mark an order as paid, ship or grant access because of `?status=success`. Always re-fetch the status from the MainMoney API with your API key, or wait for the signed webhook, then update your order.

**Allowed redirect hosts.** The merchant can restrict the hosts a link may redirect to in the portal (*SDK preferences > Allowed redirect hosts*: `shop.example.com`, or `*.example.com`; https only; empty = any public https host). A `redirect_url` on another host is refused with HTTP 400 ("Redirect URL host is not in the merchant's allowed redirect hosts."). The current list is returned as `payment_link_redirect_hosts` by the checkout preferences call.

Confirm on your server (never from the redirect):

```php
// On the page behind redirect_url: ignore ?status=, ask MainMoney.
$link = $client->paymentLinks->findByMerchantReference($orderReference);
if (($link['status'] ?? null) === 'PAID') {
    markOrderPaid($orderReference); // single-use link; for multi-payment links rely on the webhook
}
```

## List, get, cancel

```php
$page = $client->paymentLinks->list(['status' => 'ACTIVE']); // newest first
$page['count'];
$page['results']; // list of links (paginated: count, next, previous, results)

$link = $client->paymentLinks->get($id);

$link = $client->paymentLinks->cancel($id); // only an ACTIVE link; paid links cannot be cancelled
```

`list()` also accepts `page`, `page_size`, `ordering` and `search`.

## Using `url`

Send `$link['url']` to the customer. It is safe to share publicly. Keep your
API credentials on the server only.

## Expiry and single use

- `expires_at`: after this time the link stops accepting payments and its
  status becomes `EXPIRED`. Omit it for a link that does not expire.
- `single_use` (default `true`): the link closes after the first successful
  payment (status `PAID`). Set `false` to accept several payments on one link.
- `redirect_url`: where the customer is sent after paying.

## On behalf of a seller

Pass `merchantAccount` (a seller's account id) to any method to send it as the
`X-Merchant-Account` header. The link is then created for, and attributed to,
that seller (`account_id` in the response); on the other calls the seller must
own the link.

```php
$link = $client->paymentLinks->create($payload, merchantAccount: $sellerId);
$client->paymentLinks->list(['status' => 'ACTIVE'], merchantAccount: $sellerId);
$client->paymentLinks->get($id, merchantAccount: $sellerId);
$client->paymentLinks->cancel($id, merchantAccount: $sellerId);
```

The API answers 403 when the seller is unknown, is not yours or is not active.

## Errors

Failures throw `MainMoney\Aggregator\Exception\ApiException`
(`getStatusCode()`, `getErrors()`).

- 400: invalid request (missing or malformed fields).
- 409: conflict, for example reusing a `merchant_reference` already used by a link or a deposit, or cancelling a link that
  is already paid.
- 401: bad credentials (`AuthenticationException`); 403: missing scope or
  inactive seller.

## Knowing a link was paid

- Poll `$client->paymentLinks->get($id)` until `status` is `PAID` (and
  `paid_at` is set), or filter `list(['status' => 'PAID'])`.
- Or handle your webhook: the payment is reported with the usual transaction
  webhook; verify it with `$client->webhooks->verify($rawBody, $signature, $secret)`
  and match on `payment_link.merchant_reference` / `metadata`. Treat the link status from
  `get()` as the source of truth.

## Two references, reusable links and one-payment overrides

`reference` (`PL...`) is MainMoney's internal reference and the link's identity in webhooks;
`merchant_reference` is yours. Each payment has its own `merchant_reference` and a `DP...` reference.

```php
$donate = $client->paymentLinks->getOrCreate([
    'merchant_reference' => 'DONATE', 'amount_mode' => 'free', 'min_amount' => '1.00',
    'currency' => 'USD', 'single_use' => false,
]);                                                      // created once, returned unchanged afterwards
$existing = $client->paymentLinks->findByMerchantReference('DONATE'); // array|null

$session = $client->paymentLinks->createSession($donate['id'], [
    'title' => 'Order 42',            // this payer's page only
    'description' => 'Two shirts',
    'merchant_reference' => 'ORD-42', // this payment's own reference, must be unused
    'amount' => '30.00',              // fixed for this payer (free-amount links)
]);
header('Location: '.$session['url']); // signed by MainMoney, valid 24 hours
```

The link itself is never changed. Deposit webhooks for link payments carry
`payment_link: { reference, merchant_reference }`.
