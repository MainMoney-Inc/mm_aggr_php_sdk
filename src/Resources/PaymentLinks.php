<?php

declare(strict_types=1);

namespace MainMoney\Aggregator\Resources;

/**
 * Hosted payment links. Requires an API key with the PAYMENT_LINK scope.
 *
 * Every method accepts an optional `$merchantAccount` (a seller's account id)
 * which is sent as `X-Merchant-Account` to act on behalf of that seller.
 */
final class PaymentLinks extends Resource
{
    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>|list<mixed>
     */
    public function create(array $payload, ?string $idempotencyKey = null, ?string $merchantAccount = null): array
    {
        return $this->transport->post(
            'payment-links/',
            $payload,
            $this->idempotencyHeaders($idempotencyKey) + $this->merchantAccountHeaders($merchantAccount),
        );
    }

    /**
     * Returns the link carrying `$payload['merchant_reference']`, or creates it.
     *
     * An existing link is returned unchanged, so a reusable link (donations, a generic card link) is never created
     * twice.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>|list<mixed>
     */
    public function getOrCreate(array $payload, ?string $idempotencyKey = null, ?string $merchantAccount = null): array
    {
        return $this->transport->post(
            'payment-links/get-or-create/',
            $payload,
            $this->idempotencyHeaders($idempotencyKey) + $this->merchantAccountHeaders($merchantAccount),
        );
    }

    /**
     * The link carrying your `merchant_reference`, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findByMerchantReference(string $merchantReference, ?string $merchantAccount = null): ?array
    {
        $page = $this->transport->get(
            'payment-links/',
            ['merchant_reference' => $merchantReference],
            $this->merchantAccountHeaders($merchantAccount),
        );
        $first = is_array($page['results'] ?? null) ? ($page['results'][0] ?? null) : null;

        return is_array($first) ? $first : null;
    }

    /**
     * URL to pay a reusable link once with its own title, description, merchant_reference or amount.
     *
     * The overrides are signed by MainMoney (the payer cannot alter them) and apply to that payment only; the link is
     * not changed. The returned `url` is valid for 24 hours.
     *
     * @param array{title?: string, description?: string, merchant_reference?: string, amount?: string} $overrides
     *
     * @return array<string, mixed>|list<mixed>
     */
    public function createSession(string $id, array $overrides = [], ?string $merchantAccount = null): array
    {
        return $this->transport->post(
            'payment-links/'.rawurlencode($id).'/sessions/',
            $overrides,
            $this->merchantAccountHeaders($merchantAccount),
        );
    }

    /**
     * @param array<string, scalar|null> $query e.g. `status`, `merchant_reference`, `page`, `page_size`, `ordering`, `search`
     *
     * @return array<string, mixed>|list<mixed>
     */
    public function list(array $query = [], ?string $merchantAccount = null): array
    {
        return $this->transport->get('payment-links/', $query, $this->merchantAccountHeaders($merchantAccount));
    }

    /**
     * @return array<string, mixed>|list<mixed>
     */
    public function get(string $id, ?string $merchantAccount = null): array
    {
        return $this->transport->get(
            'payment-links/'.rawurlencode($id).'/',
            [],
            $this->merchantAccountHeaders($merchantAccount),
        );
    }

    /**
     * @return array<string, mixed>|list<mixed>
     */
    public function cancel(string $id, ?string $merchantAccount = null): array
    {
        return $this->transport->post(
            'payment-links/'.rawurlencode($id).'/cancel/',
            [],
            $this->merchantAccountHeaders($merchantAccount),
        );
    }
}
