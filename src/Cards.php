<?php

namespace MamoPay\Api;

/**
 * This class represents the mamopay Virtual Corporate Card
 */
class Cards
{
    private HttpClient $httpClient;

    private $endpoint = '/vcc_cards';

    private $partnerCardsEndpoint = '/partner_cards';

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * Create Partner Card (original endpoint, POST /vcc_cards)
     *
     * Issues a Partner card (formerly "virtual corporate card") to one of your business's users, with a spending
     * limit you set. It creates the same card as createPartnerCard(), which returns more of the card and is the
     * one Mamo recommends for new integrations; both appear in listPartnerCards().
     * If `transactions_limit` is omitted the card allows 1 transaction. Available on request (403 until enabled).
     *
     * Always send an Idempotency-Key (see MamoClient::withIdempotencyKey()): repeating an identical request
     * without one returns the same card but moves the amount from your balance again.
     *
     * @param float $amount The amount limit for the card
     * @param string $email Email of an existing user on your business, with a verified phone number
     * @param string $booking_id Optional booking reference associated with the card
     * @param string $verification_email Optional. If set, opening the card's url requires a one-time code sent to this address
     * @param array $params Additional parameters: card_name (display name, defaults to "Partner card"),
     *                      transactions_limit (maximum number of transactions)
     *
     * @return object{
     *     id: string,
     *     card_holder_name: string,
     *     expiry_date: string,
     *     card_user: object{id: string, name: string},
     *     url: string,
     * }
     *
     */
    public function create(float $amount, string $email, string $booking_id='', string $verification_email = '', array $params = [])
    {
        $params = array_merge(['amount' => $amount, 'email' => $email, 'booking_id' => $booking_id, 'verification_email' => $verification_email], $params);
        $params = array_filter($params, function ($value) {
            return $value !== null && $value !== '';
        });

        return $this->httpClient->sendRequest($this->endpoint, $params, $this->httpClient::METHOD_POST);
    }

    /**
     * Reveal Partner Card details (POST /vcc_cards/{identifier})
     * Works for every Partner card, whichever endpoint issued it (create() or createPartnerCard()).
     * Returns the card number (`pan`) and `cvv` as encrypted payloads, with the card holder name and expiry date.
     * These are full card credentials: don't log or store them.
     *
     * @param string $identifier Card identifier
     * @param string $session_id Session ID for the card, used to authorise the reveal request
     * @return object{
     *     id: string,
     *     card_holder_name: string,
     *     expiry_date: string,
     *     card_user: object{id: string, name: string},
     *     pan: object,
     *     cvv: object,
     * }
     */
    public function reveal(string $identifier, string $session_id)
    {
        return $this->httpClient->sendRequest($this->endpoint . '/' . $identifier, ['session_id' => $session_id], HttpClient::METHOD_POST);
    }

    /**
     * List cards
     * Lists your business's cards, sorted by card name. Partner and virtual (VCC) cards aren't included;
     * use listPartnerCards() for those.
     *
     * @param int|null $page
     * @param int|null $per_page Defaults to 100
     * @param string|null $search Matches the card name or last 4 digits
     * @param array $card_holder_identifiers Only cards owned by these users
     * @param array $statuses Any of: active, inactive, frozen, cancelled
     * @param array $types Any of: virtual, physical
     * @return object{
     *     data: array<object>,
     *     pagination_meta: object,
     * }
     */
    public function list(?int $page = null, ?int $per_page = null, ?string $search = null, array $card_holder_identifiers = [], array $statuses = [], array $types = [])
    {
        $filters = [
            'page' => $page,
            'per_page' => $per_page,
            'search' => $search,
            'card_holder_identifiers' => $card_holder_identifiers ?: null,
            'statuses' => $statuses ?: null,
            'types' => $types ?: null,
        ];

        return $this->httpClient->sendRequest('/cards', [], HttpClient::METHOD_GET, $filters);
    }

    /**
     * Create card reroute
     * Routes a card's payments to one of your customers' saved cards. The new reroute becomes the card's only
     * active reroute. Available on request in production; open in the sandbox.
     *
     * @param string $identifier Card identifier
     * @param string $saved_card_id The saved customer card ID (the same ID passed as card_id to Transaction::create())
     * @return object{
     *     data: array<object{identifier: string, saved_card_id: string, status: string}>,
     * }
     */
    public function createReroute(string $identifier, string $saved_card_id)
    {
        return $this->httpClient->sendRequest('/cards/' . $identifier . '/reroutes', ['saved_card_id' => $saved_card_id], HttpClient::METHOD_POST);
    }

    /**
     * Authorize card payment
     * Charges the saved customer card linked to the card's active reroute (see createReroute()). A 201 means the
     * charge was captured; the follow-up top-up of your Debit card account runs asynchronously.
     * Available on request in production; open in the sandbox.
     *
     * @param string $card_platform_id The card's issuing-platform ID (not the card identifier)
     * @param float $amount Amount to authorize
     * @param string $currency Currency of the amount
     * @return object{success: bool}
     */
    public function authorizePayment(string $card_platform_id, float $amount, string $currency = 'AED')
    {
        return $this->httpClient->sendRequest(
            '/cards/authorize_payment',
            ['card_platform_id' => $card_platform_id, 'amount' => $amount, 'currency' => $currency],
            HttpClient::METHOD_POST
        );
    }

    /**
     * Create Partner Card
     * Create a partner card for business transactions. This API allows you to issue virtual cards with specific
     * limits and controls for your business partners. This API is available upon request for a tailored integration.
     *
     * @param float $amount The amount limit for the partner card
     * @param string $email Email of an existing user on your business. The user must have a verified phone number
     * @param string $booking_id Optional. Your own reference, for example a booking the card is for
     * @param string $verification_email Optional. If set, opening the card's url requires a one-time code sent to this address
     * @param int|null $transactions_limit Optional. Maximum number of transactions allowed on the card
     * @param array $params Additional parameters, e.g. card_name (display name, defaults to "Partner card")
     * @return object
     */
    public function createPartnerCard(float $amount, string $email, string $booking_id = '', string $verification_email = '', ?int $transactions_limit = null, array $params = [])
    {
        $params = array_merge([
            'amount' => $amount,
            'email' => $email,
            'booking_id' => $booking_id,
            'verification_email' => $verification_email,
            'transactions_limit' => $transactions_limit,
        ], $params);
        $params = array_filter($params, function ($value) {
            return $value !== null && $value !== '';
        });

        return $this->httpClient->sendRequest($this->partnerCardsEndpoint, $params, $this->httpClient::METHOD_POST);
    }

    /**
     * Get Partner Cards List
     * Retrieve a paginated list of all partner cards for the business.
     *
     * @param int|null $page
     * @param int|null $per_page
     * @return object
     */
    public function listPartnerCards(?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest($this->partnerCardsEndpoint, [], HttpClient::METHOD_GET, ['page' => $page, 'per_page' => $per_page]);
    }

    /**
     * Get Partner Card Details
     * Retrieve detailed information about a specific partner card using its identifier.
     *
     * @param string $identifier Partner card identifier
     * @return object
     */
    public function getPartnerCard(string $identifier)
    {
        return $this->httpClient->sendRequest($this->partnerCardsEndpoint . '/' . $identifier);
    }

    /**
     * Update Partner Card
     * Update the amount limit of an active partner card. Only active cards can be updated.
     *
     * @param string $identifier Partner card identifier
     * @param float $amount The new amount limit for the partner card
     * @return object
     */
    public function updatePartnerCard(string $identifier, float $amount)
    {
        return $this->httpClient->sendRequest(
            $this->partnerCardsEndpoint . '/' . $identifier,
            ['amount' => $amount],
            HttpClient::METHOD_PATCH
        );
    }

    /**
     * Cancel Partner Card
     * Cancel an active partner card. Only active cards can be cancelled.
     *
     * @param string $identifier Partner card identifier
     * @return object
     */
    public function cancelPartnerCard(string $identifier)
    {
        return $this->httpClient->sendRequest(
            $this->partnerCardsEndpoint . '/' . $identifier . '/cancel',
            [],
            HttpClient::METHOD_PATCH
        );
    }

    /**
     * Get Partner Card Transactions
     * Retrieve a paginated list of all transactions for a specific partner card.
     *
     * @param string $identifier Partner card identifier
     * @param int|null $page
     * @param int|null $per_page
     * @return object
     */
    public function listPartnerCardTransactions(string $identifier, ?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest(
            $this->partnerCardsEndpoint . '/' . $identifier . '/transactions',
            [],
            HttpClient::METHOD_GET,
            ['page' => $page, 'per_page' => $per_page]
        );
    }

    /**
     * Get Partner Card Transaction Details
     * Retrieve detailed information about a specific transaction for a partner card.
     *
     * @param string $identifier Partner card identifier
     * @param string $transaction_identifier Transaction identifier
     * @return object
     */
    public function getPartnerCardTransaction(string $identifier, string $transaction_identifier)
    {
        return $this->httpClient->sendRequest(
            $this->partnerCardsEndpoint . '/' . $identifier . '/transactions/' . $transaction_identifier
        );
    }

    /**
     * Fetching Card Transactions
     * Fetches all transactions for cards
     *
     * @param int|null $page
     * @param int|null $per_page
     * @return object
     */
    public function transactions(?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest('/cards/transactions', [], HttpClient::METHOD_GET, ['page' => $page, 'per_page' => $per_page]);
    }

    /**
     * Fetch Transaction Details
     * Fetches detailed information for a specific card transaction
     *
     * @param string $transactionId Card transaction identifier
     * @return object
     */
    public function getTransaction(string $transactionId)
    {
        return $this->httpClient->sendRequest('/cards/transactions/' . $transactionId);
    }

    /**
     * Update Expense
     * Updates expense details such as description, invoice number, and status
     *
     * @param string $expenseId Expense identifier
     * @param string|null $invoice_number Invoice number for the expense
     * @param string|null $description Description of the expense
     * @param string|null $status Status of the expense: incomplete, pending_review, ready or synced
     * @param array $params Additional fields: expense_category_identifier, tax_rate_identifier, vendor_identifier,
     *                      payment_account_identifier, expense_account_identifier, vat_amount
     * @return object
     */
    public function updateExpense(string $expenseId, ?string $invoice_number = null, ?string $description = null, ?string $status = null, array $params = [])
    {
        $params = array_merge(array_filter([
            'invoice_number' => $invoice_number,
            'description' => $description,
            'status' => $status,
        ], function ($value) {
            return $value !== null;
        }), $params);

        return $this->httpClient->sendRequest('/expenses/' . $expenseId, $params, HttpClient::METHOD_PATCH);
    }

    /**
     * Fetching Expense Receipts
     * Fetches all expense receipts for a given business
     *
     * @param int|null $page
     * @param int|null $per_page
     * @return object
     */
    public function expenseReceipts(?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest('/expenses/receipts', [], HttpClient::METHOD_GET, ['page' => $page, 'per_page' => $per_page]);
    }

    /**
     * Fetch Expense Receipt Details
     * Fetches detailed information for a specific expense receipt
     *
     * @param string $identifier Receipt identifier
     * @return object
     */
    public function getExpenseReceipt(string $identifier)
    {
        return $this->httpClient->sendRequest('/expenses/receipts/' . $identifier);
    }
}
