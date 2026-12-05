# Changelog

## Unreleased

## 0.3.0

- **Breaking:** payment link payloads use `merchant_reference` (mandatory) instead of `reference`; the response `reference` is now the internal `PL...` reference.
- Added `paymentLinks->getOrCreate`, `findByMerchantReference` and `createSession` (per-payment title, description, reference and amount).

## 0.2.0

- Added `paymentLinks` resource: `create`, `list`, `get`, `cancel` for the Payment Links API (API key scope `PAYMENT_LINK`).
- Every payment link method accepts an optional `merchantAccount` to send `X-Merchant-Account` (act on behalf of a seller).
- Docs: `docs/payment-links.md` and README section.

## 0.1.3

- Security: the Laravel example requires `laravel/framework` ^12.71.
- Workflows declare least-privilege `permissions: contents: read` (CodeQL).
- README and Laravel example: derive the `Idempotency-Key` from the checkout session, not the reference.

## 0.1.1

- Relicensed under the MIT License.
- First release published to Packagist (`mainmoney/mm-aggr-php-sdk`).
