<?php

namespace MamoPay\Api;

use MamoPay\Api\Objects\TransactionInfo;
use MamoPay\Api\Objects\TransactionsInfo;

/**
 * Transaction
 * 
 */
class Transaction
{
    private HttpClient $httpClient;

    private $endpoint = '/payments/';

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * Fetches all transactions for a given business
     *
     * @param int|null $page
     * @param int|null $per_page Payments per page (1 to 1000, default 10)
     * @param array $params Optional filters: start_date / end_date (YYYY-MM-DD, inclusive), link_identifier,
     *                      'order_by[field]' => 'created_at', 'order_by[direction]' => 'asc'|'desc' (default desc)
     * @return TransactionsInfo
     */
    public function all(?int $page = null, ?int $per_page = null, $params = [])
    {
        $params = array_merge(['page' => $page, 'per_page' => $per_page], $params);

        return $this->httpClient->sendRequest($this->endpoint, [], $this->httpClient::METHOD_GET, $params);
    }

    /**
     * Create Payment
     * API to initiate transactions by merchant.
     * Merchant Initiated Transactions (MIT) allows a business to use card details, that were stored during previous transactions, to charge their customers.
     * @param string $card_id Saved card ID from a payment made with a save_card-enabled link
     * @param float $amount Amount to be charged
     * @param string $currency Three-letter ISO currency code, default AED
     * @param array $params Optional: send_customer_comms (bool; false stops every customer email for this payment),
     *                      custom_data, external_id, hold_and_charge_later (bool), payouts_share
     *                      (['recipient_id' => ..., 'percentage_to_recipient' => ... or 'amount_to_recipient' => ...,
     *                      'recipient_pays_fees' => bool]). send_customer_receipt is deprecated; use send_customer_comms.
     *
     * @return TransactionInfo
     */
    public function create(string $card_id, float $amount, string $currency = 'AED', $params = [])
    {
        $params = array_merge(['card_id' => $card_id, 'amount' => $amount, 'currency' => $currency], $params);

        return $this->httpClient->sendRequest($this->endpoint, $params, $this->httpClient::METHOD_POST);
    }

    /**
     * Charge an Apple Pay token against a payment link.
     * Get the token from Wallet::applePayToken(). The amount, currency and customer come from the payment link,
     * so the link needs a fixed amount and the customer's email (plus first_name / last_name). Split payments
     * and holds aren't applied to wallet charges.
     *
     * @param string $payment_link_id The payment link to charge against
     * @param string $apple_pay_token Single-use token from Wallet::applePayToken()
     * @param string|null $payment_ip Optional end customer's IP address
     * @return TransactionInfo
     */
    public function chargeApplePay(string $payment_link_id, string $apple_pay_token, ?string $payment_ip = null)
    {
        return $this->chargeWallet($payment_link_id, 'apple_pay_token', $apple_pay_token, $payment_ip);
    }

    /**
     * Charge a Google Pay token against a payment link.
     * Get the token from Wallet::googlePayToken(). The amount, currency and customer come from the payment link,
     * so the link needs a fixed amount and the customer's email (plus first_name / last_name). Split payments
     * and holds aren't applied to wallet charges.
     *
     * @param string $payment_link_id The payment link to charge against
     * @param string $google_pay_token Single-use token from Wallet::googlePayToken()
     * @param string|null $payment_ip Optional end customer's IP address
     * @return TransactionInfo
     */
    public function chargeGooglePay(string $payment_link_id, string $google_pay_token, ?string $payment_ip = null)
    {
        return $this->chargeWallet($payment_link_id, 'google_pay_token', $google_pay_token, $payment_ip);
    }

    private function chargeWallet(string $payment_link_id, string $tokenField, string $token, ?string $payment_ip)
    {
        $params = ['payment_link_id' => $payment_link_id, $tokenField => $token];
        if ($payment_ip !== null) {
            $params['payment_ip'] = $payment_ip;
        }

        return $this->httpClient->sendRequest($this->endpoint, $params, HttpClient::METHOD_POST);
    }

    /**
     * Fetch Transaction Info
     * Includes `refunds[]`, `max_refund_amount`, and `payout_shares[]` (the split that applies to the payment,
     * with each share's `release_date`).
     *
     * @param string $paymentId
     * @return TransactionInfo
     */
    public function get(string $paymentId)
    {
        return $this->httpClient->sendRequest($this->endpoint . $paymentId);
    }

    /**
     * Update payment release date
     * Holds the recipient shares of one captured payment until $release_date, or releases them with null.
     * Each share reaches the recipient's balance on the later of the release date and the settlement date,
     * and is paid out on the next date of the payout schedule (Payout::schedule()) on or after that.
     * Returns 422 if the payment has no recipient share, wasn't captured, was refunded, or a share already
     * reached the recipient's balance.
     *
     * @param string $paymentId
     * @param string|null $release_date Earliest day (YYYY-MM-DD, UAE calendar day), or null to release the hold
     * @return object{id: string, status: string, payout_shares: array<object>}
     */
    public function updateReleaseDate(string $paymentId, ?string $release_date)
    {
        return $this->httpClient->sendRequest(
            $this->endpoint . $paymentId . '/payouts_share',
            ['release_date' => $release_date],
            HttpClient::METHOD_PATCH
        );
    }

    /**
     * Refund Payment
     *
     * @param string $paymentId
     * @param float $amount
     * @param array $params
     * @return object{
     *     refund_status: string,
     *     refund_amount: float
     * }
     */
    public function refund(string $paymentId, $amount, $params = [])
    {
        $params = array_merge(['amount' => $amount], $params);

        return $this->httpClient->sendRequest($this->endpoint . $paymentId . '/refunds', $params, $this->httpClient::METHOD_POST);
    }

    /**
     * To capture an "On hold" charge.
     *
     * @param string $paymentId Transaction ID / Charge ID
     * @param float $amount Amount to be captured. Must be less than or equal to the charge's amount.
     * @param array $params
     * @return TransactionInfo
     */
    public function capture(string $paymentId, $amount, $params = [])
    {
        $params = array_merge(['amount' => $amount], $params);

        return $this->httpClient->sendRequest($this->endpoint . $paymentId . '/captures', $params, $this->httpClient::METHOD_POST);
    }

    /**
     * To reverse an "On hold" charge.
     * @param string $paymentId Transaction ID / Charge ID
     * @param array $params
     * @return TransactionInfo
     */
    public function reverse(string $paymentId, $params = [])
    {
        return $this->httpClient->sendRequest($this->endpoint . $paymentId . '/reverses', $params, $this->httpClient::METHOD_POST);
    }
}
