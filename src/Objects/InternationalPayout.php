<?php

namespace MamoPay\Api\Objects;

use MamoPay\Api\Traits\PropertySetterTrait;

/**
 * This object represents a MamoPay International Payout response.
 * Returned by POST /international_payouts.
 */
class InternationalPayout
{
    use PropertySetterTrait;

    /** @var string Unique identifier of the international payout (PYT-...) */
    public string $id;

    /** @var string Same value as id */
    public string $identifier;

    /** @var string|null Relationship between you and the recipient, if provided on the request */
    public ?string $relationship;

    /**
     * Current status of the payout: Processing, Processed, Failed or Held by bank.
     *
     * @var string
     */
    public string $status;

    /** @var string Recipient's bank account */
    public string $recipient_account;

    /** @var string Type of the recipient (individual or business) */
    public string $recipient_type;

    /** @var string Recipient's name */
    public string $name;

    /** @var string The reason / category for this payout */
    public string $reason;

    /** @var string Free-text description of what the payout is for */
    public string $description;

    /** @var float The AED amount converted and sent to the recipient, after the payout fee and VAT are taken out */
    public float $source_amount;

    /** @var float Amount received by the recipient, in the destination currency */
    public float $amount;

    /** @var string Destination currency */
    public string $currency;

    /** @var float Applied exchange rate */
    public float $exchange_rate;

    /** @var float Payout fee amount */
    public float $payout_fee_amount;

    /** @var float VAT applied on the payout fee */
    public float $payout_fee_vat_amount;

    /** @var float Total amount deducted from the merchant's balance including fees */
    public float $total_deduction_amount;

    /** @var object Recipient's bank details used for the payout */
    public object $bank;

    /** @var string The date the payout was created at */
    public string $created_at;
}
