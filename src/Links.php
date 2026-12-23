<?php

namespace MamoPay\Api;

use MamoPay\Api\Objects\PaymentLink;
use MamoPay\Api\Objects\PaymentLinks;

/**
 * This class represents the mamopay links resource
 */
class Links
{
    private HttpClient $httpClient;
    private $endpoint = '/links/';

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * get all Payment Links
     *
     * @param int|null $page Page number (1-indexed, default 1)
     * @param int|null $per_page Links per page (1 to 1000)
     * @return PaymentLinks
     */
    public function all(?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest($this->endpoint, [], HttpClient::METHOD_GET, ['page' => $page, 'per_page' => $per_page]);
    }

    /**
     * Create Payment Link
     *
     * Notable optional $params:
     * - send_customer_comms (bool, default true): false stops every email Mamo sends to the customer.
     *   send_customer_receipt is deprecated in favour of it.
     * - payout_shares (array, up to 50 items): split each payment across recipients, e.g.
     *   [['recipient_id' => 'REP-...', 'percentage_to_recipient' => 10, 'recipient_pays_fees' => false]].
     *   All items must use the same mode (percentage_to_recipient or amount_to_recipient).
     *   Add 'release_date' => 'YYYY-MM-DD' to an item to hold that recipient's share until that day; per-payment
     *   holds are set with Transaction::updateReleaseDate(). The single payouts_share object is the legacy form.
     * - first_name, last_name, email, phone_number: prefill the customer details at checkout.
     * - subscription_id: attach a subscription created with Subscription::create().
     * - hold_and_charge_later, save_card, payment_methods (['card', 'wallet']), rules, custom_data,
     *   external_id (metadata only, not an idempotency key), terms_and_conditions_url, expiration_date, lang.
     *
     * @param string $title
     * @param float|null $amount
     * @param string $returnUrl
     * @param array $params
     *
     * @return PaymentLink
     */
    public function create(string $title, ?float $amount = null, string $returnUrl = '', array $params = [])
    {
        $params = array_merge(['title' => $title, 'amount' => $amount, 'return_url' => $returnUrl], $params);

        return $this->httpClient->sendRequest($this->endpoint, $params, $this->httpClient::METHOD_POST);
    }

    /**
     * get PaymentLink Info
     *
     * @param string $linkID
     * @return PaymentLink
     */
    public function get($linkID)
    {
        return $this->httpClient->sendRequest($this->endpoint . $linkID);
    }

    /**
     * Update Payment Link
     * Accepts the same fields as create(). payout_shares replaces the whole split rather than merging;
     * leaving send_customer_comms out keeps the link's current value.
     *
     * @param string $linkID
     * @param array $params
     *
     * @return PaymentLink
     */
    public function update($linkID, $params)
    {
        return $this->httpClient->sendRequest($this->endpoint . $linkID, $params, $this->httpClient::METHOD_PATCH);
    }

    /**
     * Delete Payment Link
     *
     * @param [type] $linkID
     * @return bool
     */
    public function delete($linkID)
    {
        return $this->httpClient->sendRequest($this->endpoint . $linkID, [], $this->httpClient::METHOD_DELETE);
    }
}
