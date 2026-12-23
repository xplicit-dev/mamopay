<?php

namespace MamoPay\Api;

/**
 * Seller-led marketplace: connect to sellers that have their own Mamo accounts and create payment
 * links on their behalf, earning a commission. Requires the seller-led marketplace model to be enabled
 * on your account; until then these endpoints return 403 FORBIDDEN_ACCESS.
 *
 * Refunds on these payments are shared with the marketplace in the ratio of the original split, and
 * payment.* / dispute.* webhooks for them also reach the marketplace's own webhooks, with a `seller` block.
 */
class Marketplace
{
    public const CONNECTION_STATUS_PENDING = 'pending';
    public const CONNECTION_STATUS_ACCEPTED = 'accepted';

    private HttpClient $httpClient;

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * Request seller connection
     * Emails the seller's admins a request to connect. New connection identifiers start with `CONN-`.
     *
     * @param string $email Login email of any user on the seller's Mamo account
     * @return object{
     *     data: object{identifier: string, status: string},
     *     success: bool,
     * }
     */
    public function requestConnection(string $email)
    {
        return $this->httpClient->sendRequest('/marketplace_connections', ['email' => $email], HttpClient::METHOD_POST);
    }

    /**
     * List marketplace connections
     * An accepted connection returns the seller's `identifier` (MER-...) and `business_name`;
     * `seller` is null while the connection is pending.
     *
     * @param string|null $status Optional filter: pending or accepted. Omit to return both.
     * @param int|null $page
     * @param int|null $per_page Defaults to 100
     * @return object{
     *     data: array<object{identifier: string, status: string, seller: object|null, created_at: string}>,
     *     pagination_meta: object,
     * }
     */
    public function connections(?string $status = null, ?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest(
            '/marketplace_connections',
            [],
            HttpClient::METHOD_GET,
            ['status' => $status, 'page' => $page, 'per_page' => $per_page]
        );
    }

    /**
     * Create marketplace payment link
     * Creates a payment link on a connected seller's account. Accepts the same fields as
     * Links::create() (amount, amount_currency, return_url, send_customer_comms, ...) via $params.
     *
     * Your commission goes in `payouts_share`: ['percentage_to_recipient' => 10] or
     * ['amount_to_recipient' => 5], plus optional `recipient_pays_fees` and `release_date` (YYYY-MM-DD).
     *
     * @param string $seller_identifier The seller.identifier (MER-...) of an accepted connection
     * @param string $title The title of the payment link, shown to the buyer
     * @param array $params Other payment link fields, including payouts_share
     * @return object The created payment link
     */
    public function createLink(string $seller_identifier, string $title, array $params = [])
    {
        $params = array_merge(['seller_identifier' => $seller_identifier, 'title' => $title], $params);

        return $this->httpClient->sendRequest('/marketplace/links', $params, HttpClient::METHOD_POST);
    }

    /**
     * List marketplace payments
     * Payments made on links you created for connected sellers, newest first. Read access stays open after a
     * connection ends.
     *
     * @param array $filters Optional: start_date / end_date (YYYY-MM-DD, inclusive, UTC+4), link_identifier,
     *                       seller_identifier, status (confirmation_required, processing, authorized,
     *                       card_verified, captured, failed, voided), 'order_by[field]' => 'created_at' and
     *                       'order_by[direction]' => 'asc'|'desc' (send both)
     * @param int|null $page
     * @param int|null $per_page 1 to 1000, default 10
     * @return object{
     *     data: array<object>,
     *     pagination_meta: object,
     * }
     */
    public function payments(array $filters = [], ?int $page = null, ?int $per_page = null)
    {
        $filters = array_merge(['page' => $page, 'per_page' => $per_page], $filters);

        return $this->httpClient->sendRequest('/marketplace/payments', [], HttpClient::METHOD_GET, $filters);
    }

    /**
     * Fetch marketplace payment
     * The payment, including `seller` {identifier, business_name}, `refunds[]` and `max_refund_amount`.
     *
     * @param string $paymentId
     * @return object
     */
    public function getPayment(string $paymentId)
    {
        return $this->httpClient->sendRequest('/marketplace/payments/' . $paymentId);
    }

    /**
     * Refund marketplace payment
     * Refunds a captured payment made on a link you created, in full or in part. The refund is shared with the
     * seller in the ratio of the original split: you give back your commission on the refunded part and the
     * seller's balance funds the rest. Only while the connection to that seller is still accepted.
     *
     * @param string $paymentId
     * @param float $amount Amount to refund in this call (not a running total), in the payment's currency
     * @return object{
     *     refund_status: string,
     *     refund_amount: float,
     * }
     */
    public function refundPayment(string $paymentId, float $amount)
    {
        return $this->httpClient->sendRequest(
            '/marketplace/payments/' . $paymentId . '/refunds',
            ['amount' => $amount],
            HttpClient::METHOD_POST
        );
    }
}
