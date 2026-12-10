<?php

namespace MamoPay\Api;

use MamoPay\Api\Objects\BusinessInfo;

class MamoClient
{
    public $httpClient;

    /**
     * MamoPay Client
     * @param string $apikey
     * @param bool $use_sandbox
     */
    public function __construct($apikey='', $use_sandbox = false)
    {
        $this->httpClient = new HttpClient($apikey, $use_sandbox);
    }

    /**
     * Return a copy of this client that sends an `Idempotency-Key` header on write requests
     * (POST, PUT, PATCH, DELETE), so an interrupted request can be retried without being processed twice.
     * The original client is unchanged.
     *
     * A key can be used once per endpoint (kept for about 7 days). Re-sending it after the first request
     * succeeded, or while it is still running, returns 409 with error_code IDEMPOTENCY_KEY_NOT_UNIQUE.
     * Use one key per logical operation, for example:
     *
     *     $client->withIdempotencyKey('payout-' . $orderId)->payout()->issue(...);
     *
     * @param string $idempotencyKey A unique key, such as a UUID
     * @return static
     */
    public function withIdempotencyKey(string $idempotencyKey)
    {
        $client = clone $this;
        $client->httpClient = $this->httpClient->withIdempotencyKey($idempotencyKey);

        return $client;
    }

    /**
     * fetch business info
     *
     * @return BusinessInfo
     */
    public function me()
    {
        return $this->httpClient->sendRequest('/me');
    }

    /**
     * Fetch Account Balances
     * API to fetch the balances of the merchant's different Mamo accounts.
     *
     * @return object{
     *     wallets: array<object{
     *         id: string,
     *         currency: string,
     *         balance: float,
     *         type: string,
     *     }>,
     * }
     */
    public function mybalance()
    {
        return $this->httpClient->sendRequest('/finances');
    }

    /**
     * Payment Links
     *
     * @return Links
     */
    public function links()
    {
        return (new Links($this->httpClient));
    }

    /**
     * Transactions
     *
     * @return Transaction
     */
    public function transaction()
    {
        return (new Transaction($this->httpClient));
    }

    /**
     * Subscriptions
     *
     * @return Subscription
     */
    public function subscription()
    {
        return (new Subscription($this->httpClient));
    }

    /**
     * Payouts
     *
     * @return Payout
     */
    public function payout()
    {
        return (new Payout($this->httpClient));
    }

    /**
     * Webhooks
     *
     * @return Webhook
     */
    public function webhook()
    {
        return (new Webhook($this->httpClient));
    }

    /**
     * Recipients
     *
     * @return Recipient
     */
    public function recipient()
    {
        return (new Recipient($this->httpClient));
    }

    /**
     * Card
     *
     * @return Cards
     */
    public function card()
    {
        return (new Cards($this->httpClient));
    }

    /**
     * Invoices
     *
     * @return Invoice
     */
    public function invoice()
    {
        return (new Invoice($this->httpClient));
    }

    /**
     * Wallets (Apple Pay / Google Pay tokens)
     *
     * @return Wallet
     */
    public function wallet()
    {
        return (new Wallet($this->httpClient));
    }

    /**
     * Marketplace (seller-led)
     *
     * @return Marketplace
     */
    public function marketplace()
    {
        return (new Marketplace($this->httpClient));
    }

    /**
     * Disputes
     *
     * @return Dispute
     */
    public function dispute()
    {
        return (new Dispute($this->httpClient));
    }

    /**
     * Expenses
     *
     * @return Expenses
     */
    public function expense()
    {
        return (new Expenses($this->httpClient));
    }
}
