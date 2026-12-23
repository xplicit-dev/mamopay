<?php

namespace MamoPay\Api\Objects;

use MamoPay\Api\Traits\PropertySetterTrait;

/**
 * This object represents MamoPay Transaction Info.
 */
class TransactionInfo
{
    use PropertySetterTrait;

    /** @var string Status of the payment
     * confirmation_required | captured | refund_initiated | processing | failed | refunded
     */
    public string $status;

    /** @var string Payment ID */
    public string $id;

    /** @var float Amount of the payment */
    public float $amount;

    /** @var string Currency of the payment amount */
    public string $amount_currency;

    /** @var float Amount of the refund */
    public float $refund_amount;

    /** @var string Status of the refund */
    public string $refund_status;

    /** @var object Additional custom data */
    public object $custom_data;

    /** @var string Date when the payment was created */
    public string $created_date;

    /** @var string Subscription ID (set for recurring payments, null for one-time payments) */
    public ?string $subscription_id;

    /** @var string Next payment date (set for recurring payments, null for one-time payments) */
    public ?string $next_payment_date;

    /** @var float Amount of the settlement */
    public float $settlement_amount;

    /** @var string Currency of the settlement amount */
    public string $settlement_currency;

    /** @var string Date of the settlement */
    public string $settlement_date;

    /** @var ?CustomerDetails Customer details */
    public ?CustomerDetails $customer_details;

    /** @var ?PaymentMethod|object Payment method details */
    public ?PaymentMethod $payment_method;

    /** @var string Settlement fee in AED */
    public string $settlement_fee;

    /** @var string Settlement VAT in AED */
    public string $settlement_vat;

    /** @var string|null Payment link ID (nullable)*/
    public ?string $payment_link_id;

    /** @var string|null Payment link URL (nullable)*/
    public ?string $payment_link_url;

    /** @var string|null External ID (nullable) */
    public ?string $external_id;

    /** @var string|null Error code (nullable) */
    public ?string $error_code;

    /** @var string|null Error message (nullable) */
    public ?string $error_message;

    /**
     * A breakdown of each individual refund issued against this payment.
     * Empty if the payment hasn't been refunded.
     *
     * @var array<object>|null
     */
    public ?array $refunds = null;

    /** @var float|null The maximum amount that can still be refunded on this payment. */
    public ?float $max_refund_amount = null;

    /**
     * The split that applies to this payment: recipient_id, percentage_to_recipient or amount_to_recipient,
     * recipient_pays_fees and release_date. Returned by Fetch payment info and List payments; not in webhooks.
     *
     * @var array<object>|null
     */
    public ?array $payout_shares = null;

    /**
     * The connected seller ({identifier, business_name}) on payments made on seller-led marketplace links,
     * including in payment.* / dispute.* webhook payloads sent to the marketplace.
     *
     * @var object|null
     */
    public ?object $seller = null;
}
