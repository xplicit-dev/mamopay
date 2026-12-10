<?php

namespace MamoPay\Api;

/**
 * Expenses: expense transactions (successful card transactions you attach expense details to),
 * expense categories, accounting lookups, receipts, and expense updates.
 *
 * Card transactions themselves (GET /cards/transactions) are on Cards::transactions().
 */
class Expenses
{
    public const STATUS_INCOMPLETE = 'incomplete';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_READY = 'ready';
    public const STATUS_SYNCED = 'synced';

    private HttpClient $httpClient;

    private $transactionsEndpoint = '/expense_transactions';

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * List expense categories
     * Alphabetical. Use a category's `identifier` as `category_identifier` in updateTransaction().
     *
     * @param string|null $query Optional case-insensitive filter on the category name
     * @param int|null $page
     * @param int|null $per_page Defaults to 10
     * @return object
     */
    public function categories(?string $query = null, ?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest(
            '/expense_categories',
            [],
            HttpClient::METHOD_GET,
            ['query' => $query, 'page' => $page, 'per_page' => $per_page]
        );
    }

    /**
     * Search expense transactions
     * Newest first. Note: this response uses camelCase keys (amountCurrency, paginationMeta).
     * Don't call this through a client with an Idempotency-Key: a repeated search with the same key returns 409.
     *
     * @param string|null $start_date Only include transactions created on or after this date (YYYY-MM-DD)
     * @param string|null $end_date Only include transactions created on or before this date (YYYY-MM-DD)
     * @param int|null $page
     * @param int|null $per_page Defaults to 100
     * @return object
     */
    public function searchTransactions(?string $start_date = null, ?string $end_date = null, ?int $page = null, ?int $per_page = null)
    {
        $params = $this->withoutNulls(['page' => $page, 'per_page' => $per_page]);
        $filters = $this->withoutNulls(['start_date' => $start_date, 'end_date' => $end_date]);
        if (! empty($filters)) {
            $params['filters'] = $filters;
        }

        return $this->httpClient->sendRequest($this->transactionsEndpoint, (object) $params, HttpClient::METHOD_POST);
    }

    /**
     * Fetch expense transaction details
     *
     * @param string $identifier Expense transaction identifier
     * @return object
     */
    public function getTransaction(string $identifier)
    {
        return $this->httpClient->sendRequest($this->transactionsEndpoint . '/' . $identifier);
    }

    /**
     * Update expense transaction
     *
     * @param string $identifier Expense transaction identifier
     * @param array $params Any of: description, category_identifier, status (incomplete, pending_review, ready,
     *                      synced), invoice_number, tax_rate_identifier, vendor_identifier,
     *                      payment_account_identifier, expense_account_identifier, vat_amount (at most 25% of
     *                      the transaction amount; null clears it)
     * @return object
     */
    public function updateTransaction(string $identifier, array $params)
    {
        return $this->httpClient->sendRequest($this->transactionsEndpoint . '/' . $identifier, $params, HttpClient::METHOD_PATCH);
    }

    /**
     * List accounting vendors
     *
     * @param string|null $transaction_id Optional expense transaction identifier used to scope the results
     * @param string|null $search Optional case-insensitive filter on the vendor name
     * @param int|null $page
     * @param int|null $per_page Defaults to 100
     * @return object
     */
    public function vendors(?string $transaction_id = null, ?string $search = null, ?int $page = null, ?int $per_page = null)
    {
        return $this->accountingList('vendors', $transaction_id, $search, $page, $per_page);
    }

    /**
     * List accounting tax rates
     *
     * @param string|null $transaction_id Optional expense transaction identifier used to scope the results
     * @param string|null $search Optional case-insensitive filter on the tax rate name
     * @param int|null $page
     * @param int|null $per_page Defaults to 100
     * @return object
     */
    public function taxRates(?string $transaction_id = null, ?string $search = null, ?int $page = null, ?int $per_page = null)
    {
        return $this->accountingList('tax_rates', $transaction_id, $search, $page, $per_page);
    }

    /**
     * List accounting expense accounts
     *
     * @param string|null $transaction_id Optional expense transaction identifier used to scope the results
     * @param string|null $search Optional case-insensitive filter on the expense account name
     * @param int|null $page
     * @param int|null $per_page Defaults to 100
     * @return object
     */
    public function expenseAccounts(?string $transaction_id = null, ?string $search = null, ?int $page = null, ?int $per_page = null)
    {
        return $this->accountingList('expense_accounts', $transaction_id, $search, $page, $per_page);
    }

    /**
     * List accounting payment accounts
     *
     * @param string|null $transaction_id Optional expense transaction identifier used to scope the results
     * @param string|null $search Optional case-insensitive filter on the payment account institution name
     * @param int|null $page
     * @param int|null $per_page Defaults to 100
     * @return object
     */
    public function paymentAccounts(?string $transaction_id = null, ?string $search = null, ?int $page = null, ?int $per_page = null)
    {
        return $this->accountingList('payment_accounts', $transaction_id, $search, $page, $per_page);
    }

    /**
     * Upload expense receipts
     * PNG, JPG/JPEG, HEIC, WebP or PDF, up to 10 MB each and 5 files per request.
     *
     * @param string $identifier Card transaction ID (CTX-...) or its expense ID (EXP-...)
     * @param array<string|\CURLFile> $files File paths or CURLFile instances
     * @return object{success: bool, data: object}
     */
    public function uploadReceipts(string $identifier, array $files)
    {
        $mimeTypes = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'heic' => 'image/heic', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];

        $parts = [];
        foreach ($files as $file) {
            if (! ($file instanceof \CURLFile)) {
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $file = new \CURLFile($file, isset($mimeTypes[$extension]) ? $mimeTypes[$extension] : null);
            }
            $parts[] = $file;
        }

        return $this->httpClient->sendMultipartRequest(
            $this->transactionsEndpoint . '/' . $identifier . '/receipts',
            ['files' => $parts],
            HttpClient::METHOD_POST
        );
    }

    /**
     * Delete expense receipt
     *
     * @param string $identifier Card transaction ID (CTX-...) or its expense ID (EXP-...)
     * @param int $receipt_id The receipt's `id` from getTransaction()
     * @return object{success: bool}
     */
    public function deleteReceipt(string $identifier, int $receipt_id)
    {
        return $this->httpClient->sendRequest(
            $this->transactionsEndpoint . '/' . $identifier . '/receipts/' . $receipt_id,
            [],
            HttpClient::METHOD_DELETE
        );
    }

    /**
     * Update expense
     *
     * @param string $expenseId Expense identifier (EXP-...)
     * @param array $params Any of: description, invoice_number, status, expense_category_identifier,
     *                      tax_rate_identifier, vendor_identifier, payment_account_identifier,
     *                      expense_account_identifier, vat_amount
     * @return object
     */
    public function update(string $expenseId, array $params)
    {
        return $this->httpClient->sendRequest('/expenses/' . $expenseId, $params, HttpClient::METHOD_PATCH);
    }

    /**
     * List expense receipts
     *
     * @param int|null $page
     * @param int|null $per_page
     * @return object
     */
    public function receipts(?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest('/expenses/receipts', [], HttpClient::METHOD_GET, ['page' => $page, 'per_page' => $per_page]);
    }

    /**
     * Fetch expense receipt details
     *
     * @param string $identifier Expense identifier
     * @return object
     */
    public function getReceipt(string $identifier)
    {
        return $this->httpClient->sendRequest('/expenses/receipts/' . $identifier);
    }

    private function accountingList(string $resource, $transaction_id, $search, $page, $per_page)
    {
        return $this->httpClient->sendRequest(
            $this->transactionsEndpoint . '/accounting/' . $resource,
            [],
            HttpClient::METHOD_GET,
            ['transaction_id' => $transaction_id, 'search' => $search, 'page' => $page, 'per_page' => $per_page]
        );
    }

    private function withoutNulls(array $values): array
    {
        return array_filter($values, function ($value) {
            return $value !== null;
        });
    }
}
