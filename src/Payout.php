<?php

namespace MamoPay\Api;

use MamoPay\Api\Objects\Disbursement;
use MamoPay\Api\Objects\DisbursementInfo;

class Payout
{
    // Allowed `reason` values for international payouts
    public const REASON_BUSINESS_EXPENSE_PAYMENT = 'business_expense_payment';
    public const REASON_COMMERCIAL_PAYMENT = 'commercial_payment';
    public const REASON_DEBIT_TRANSFER = 'debit_transfer';
    public const REASON_EDUCATION = 'education';
    public const REASON_FEE_PAYMENT = 'fee_payment';
    public const REASON_GIFT_PAYMENT = 'gift_payment';
    public const REASON_GOODS_AND_SERVICES_PAYMENT = 'goods_and_services_payment';
    public const REASON_INSURANCE_PAYMENT = 'insurance_payment';
    public const REASON_INVESTMENT_SETTLEMENT = 'investment_settlement';
    public const REASON_LOAN_REPAYMENT = 'loan_repayment';
    public const REASON_MEDICAL_SERVICE_PAYMENT = 'medical_service_payment';
    public const REASON_PAYMENT_OF_SALARY = 'payment_of_salary';
    public const REASON_PROPERTY_RENTAL_PAYMENT = 'property_rental_payment';
    public const REASON_SUPPLIER_PAYMENT = 'supplier_payment';

    // Payout schedule frequencies. `custom` is set up by Mamo and can't be changed through the API.
    public const SCHEDULE_DAILY = 'daily';
    public const SCHEDULE_WEEKLY = 'weekly';
    public const SCHEDULE_MONTHLY = 'monthly';
    public const SCHEDULE_CUSTOM = 'custom';

    private HttpClient $httpClient;

    private $endpoint = '/payouts/';

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * Fetch all Disbursement Info
     * Note: the API currently returns all payouts in one response; page / per_page are sent but may be ignored.
     *
     * @param int|null $page
     * @param int|null $per_page
     * @return array<DisbursementInfo>
     */
    public function all(?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest($this->endpoint, [], HttpClient::METHOD_GET, ['page' => $page, 'per_page' => $per_page]);
    }

    /**
     * Allows the issuance of disbursement
     *
     * @param string $account_no Recipient's IBAN / account number. Ignored when $recipient_id is provided.
     * @param float $amount Amount to be paid
     * @param string $first_name Name of the business or first name of the individual. Ignored when $recipient_id is provided.
     * @param string $last_name Recipient's last name. Ignored when $recipient_id is provided.
     * @param string $reason Description of what the payment is for
     * @param string $transfer_method Type of transfer. Currently only bank account transfers are supported (BANK_ACCOUNT)
     * @param string $recipient_id Optional. Identifier of a saved recipient (from the Create Recipient API). When provided,
     *                             the recipient's saved bank details are used and raw bank-detail fields can be omitted.
     * @param array $params Additional parameters
     * @return DisbursementInfo
     */
    public function issue($account_no, $amount, $first_name, $last_name = '', $reason = '', $transfer_method = 'BANK_ACCOUNT', $recipient_id = null, array $params = [])
    {
        $disbursement = (new Disbursement())->set([
            'account' => $account_no,
            'amount' => $amount,
            'first_name_or_business_name' => $first_name,
            'last_name' => $last_name,
            'reason' => $reason,
            'transfer_method' => $transfer_method,
        ]);
        if ($recipient_id !== null) {
            $disbursement->recipient_id = $recipient_id;
        }
        if (!empty($params)) {
            $disbursement->set($params);
        }
        return $this->issueMultiple([$disbursement])[0];
    }

    /**
     * Allows the issuance of disbursements in bulk
     *
     * @param Disbursement[] $disbursements An array of DisbursementInfo objects.
     * @return array<DisbursementInfo>
     */
    public function issueMultiple(array $disbursements)
    {
        return $this->httpClient->sendRequest($this->endpoint, ['disbursements' => $disbursements], HttpClient::METHOD_POST);
    }

    /**
     * Create International Payout
     * Initiates an international payout to an existing recipient (created via the Create Recipient API).
     * The destination currency and corridor are determined by the recipient's bank details.
     * Exactly one of $source_amount or $destination_amount must be provided - not both.
     *
     * @param string $recipient_id The identifier of an existing recipient
     * @param string $reason The reason / category for this payout, one of the REASON_* constants
     * @param string|null $source_amount The amount to deduct from the merchant's balance as a string, always in AED. The minimum is dynamic.
     * @param string|null $destination_amount The amount the recipient should receive as a string, in the recipient's destination currency.
     * @param string $description Optional free-text description of what the payout is for
     * @param string|null $idempotency_key Optional Idempotency-Key header value. When null, the client's key
     *                                     (MamoClient::withIdempotencyKey()) is used, or else one is generated.
     *                                     Reusing a key within ~7 days returns 409 IDEMPOTENCY_KEY_NOT_UNIQUE.
     * @param string|null $relationship Relationship between you and the recipient (RecipientInfo::RELATIONSHIP_*).
     *                                  Required for the India (IN) corridor.
     * @return object
     */
    public function createInternational(string $recipient_id, string $reason, ?string $source_amount = null, ?string $destination_amount = null, string $description = '', ?string $idempotency_key = null, ?string $relationship = null)
    {
        $params = array_filter([
            'recipient_id' => $recipient_id,
            'reason' => $reason,
            'relationship' => $relationship,
            'source_amount' => $source_amount,
            'destination_amount' => $destination_amount,
            'description' => $description,
        ], function ($value) {
            return $value !== null && $value !== '';
        });

        if ($idempotency_key === null) {
            $idempotency_key = $this->httpClient->getIdempotencyKey();
        }
        if ($idempotency_key === null) {
            $idempotency_key = 'mamo-php-' . bin2hex(random_bytes(16));
        }

        return $this->httpClient->sendRequest(
            '/international_payouts',
            $params,
            HttpClient::METHOD_POST,
            [],
            ['Idempotency-Key: ' . $idempotency_key]
        );
    }

    /**
     * Fetch Disbursement Info
     *
     * @param string $disbursementId Payout ID (PYT-...)
     * @return DisbursementInfo
     */
    public function get(string $disbursementId)
    {
        return $this->httpClient->sendRequest($this->endpoint . $disbursementId);
    }

    /**
     * Fetch payout schedule
     * When recipients' balances from split payments (payout_shares) are paid out to their bank accounts.
     * The default is monthly on day 1; payout runs start at 08:00 UAE time.
     *
     * @return object{
     *     frequency: string,
     *     day_of_week: string|null,
     *     day_of_month: int|null,
     *     next_payout_date: string|null,
     * }
     */
    public function schedule()
    {
        return $this->httpClient->sendRequest('/payouts/schedule');
    }

    /**
     * Update payout schedule
     * Replaces the whole schedule; it applies from the next payout run. A `custom` schedule set up by Mamo
     * can't be changed here (422).
     *
     * @param string $frequency One of SCHEDULE_DAILY, SCHEDULE_WEEKLY, SCHEDULE_MONTHLY
     * @param string|null $day_of_week Required for weekly: sunday ... saturday. Must be null otherwise.
     * @param int|null $day_of_month Required for monthly: 1 to 31 (in shorter months the payout runs on the
     *                               last day). Must be null otherwise.
     * @return object The updated schedule, as returned by schedule()
     */
    public function updateSchedule(string $frequency, ?string $day_of_week = null, ?int $day_of_month = null)
    {
        $params = ['frequency' => $frequency];
        // The API rejects a day field the frequency doesn't use, so only send the ones given
        if ($day_of_week !== null) {
            $params['day_of_week'] = $day_of_week;
        }
        if ($day_of_month !== null) {
            $params['day_of_month'] = $day_of_month;
        }

        return $this->httpClient->sendRequest('/payouts/schedule', $params, HttpClient::METHOD_PATCH);
    }
}
