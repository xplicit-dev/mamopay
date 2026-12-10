<?php

namespace MamoPay\Api\Events;

/**
 * Webhook event names, used in `enabled_events` when registering a webhook and received in the
 * `event_type` field of each delivery.
 *
 * The `charge.*` events were renamed to `payment.*`. Mamo still dispatches both names for the same event,
 * so subscribe to one or the other, not both, or each event is delivered twice.
 */
class WebhookEvent
{
    public const PAYMENT_FAILED = "payment.failed";
    public const PAYMENT_SUCCEEDED = "payment.succeeded";
    public const PAYMENT_REFUND_INITIATED = "payment.refund_initiated";
    public const PAYMENT_REFUNDED = "payment.refunded";
    public const PAYMENT_REFUND_FAILED = "payment.refund_failed";
    public const PAYMENT_CARD_VERIFIED = "payment.card_verified";
    public const PAYMENT_AUTHORIZED = "payment.authorized";
    public const PAYMENT_VOIDED = "payment.voided";

    public const SUBSCRIPTION_FAILED = "subscription.failed";
    public const SUBSCRIPTION_SUCCEEDED = "subscription.succeeded";

    public const PAYMENT_LINK_CREATE = "payment_link.create";

    public const PAYOUT_PROCESSED = "payout.processed";
    public const PAYOUT_FAILED = "payout.failed";

    public const EXPENSE_CREATE = "expense.create";
    public const EXPENSE_UPDATE = "expense.update";
    public const CARD_TRANSACTION_CREATE = "card_transaction.create";
    public const CARD_TRANSACTION_UPDATE = "card_transaction.update";

    public const DISPUTE_RECEIVED = "dispute.received";
    public const DISPUTE_EVIDENCE_SUBMITTED = "dispute.evidence_submitted";
    public const DISPUTE_WON = "dispute.won";
    public const DISPUTE_LOST = "dispute.lost";
    public const DISPUTE_EXPIRED = "dispute.expired";
    public const DISPUTE_CLOSED = "dispute.closed";

    public const ACCOUNT_STATUS_UPDATED = "account.status_updated";

    public const MARKETPLACE_CONNECTION_PENDING = "marketplace_connection.pending";
    public const MARKETPLACE_CONNECTION_ACCEPTED = "marketplace_connection.accepted";
    public const MARKETPLACE_CONNECTION_EXPIRED = "marketplace_connection.expired";

    /** @deprecated Legacy alias of PAYMENT_FAILED */
    public const CHARGE_FAILED = "charge.failed";
    /** @deprecated Legacy alias of PAYMENT_SUCCEEDED */
    public const CHARGE_SUCCEEDED = "charge.succeeded";
    /** @deprecated Legacy alias of PAYMENT_REFUND_INITIATED */
    public const CHARGE_REFUND_INITIATED = "charge.refund_initiated";
    /** @deprecated Legacy alias of PAYMENT_REFUNDED */
    public const CHARGE_REFUNDED = "charge.refunded";
    /** @deprecated Legacy alias of PAYMENT_REFUND_FAILED */
    public const CHARGE_REFUND_FAILED = "charge.refund_failed";
    /** @deprecated Legacy alias of PAYMENT_CARD_VERIFIED */
    public const CHARGE_CARD_VERIFIED = "charge.card_verified";
    /** @deprecated Legacy alias of PAYMENT_AUTHORIZED */
    public const CHARGE_AUTHORIZED = "charge.authorized";
    /** @deprecated Legacy alias of PAYMENT_VOIDED */
    public const CHARGE_VOIDED = "charge.voided";

    /** Payment and subscription events, plus payment link creation (the API's default selection). */
    public const PAYMENT_EVENT_TYPES = [
        self::PAYMENT_FAILED,
        self::PAYMENT_SUCCEEDED,
        self::PAYMENT_REFUND_INITIATED,
        self::PAYMENT_REFUNDED,
        self::PAYMENT_REFUND_FAILED,
        self::PAYMENT_CARD_VERIFIED,
        self::PAYMENT_AUTHORIZED,
        self::PAYMENT_VOIDED,
        self::SUBSCRIPTION_FAILED,
        self::SUBSCRIPTION_SUCCEEDED,
        self::PAYMENT_LINK_CREATE,
    ];

    /**
     * Legacy event list, unchanged since v2.2.0: payment events use the old charge.* names.
     * For every current event with the payment.* names, use ALL_CURRENT_EVENT_TYPES.
     */
    public const ALL_EVENT_TYPES = [
        self::CHARGE_FAILED,
        self::CHARGE_SUCCEEDED,
        self::CHARGE_REFUND_INITIATED,
        self::CHARGE_REFUNDED,
        self::CHARGE_REFUND_FAILED,
        self::CHARGE_CARD_VERIFIED,
        self::CHARGE_AUTHORIZED,
        self::SUBSCRIPTION_FAILED,
        self::SUBSCRIPTION_SUCCEEDED,
        self::PAYMENT_LINK_CREATE,
        self::PAYOUT_PROCESSED,
        self::PAYOUT_FAILED,
    ];

    /** Every current event name, with payment.* instead of the legacy charge.* names. */
    public const ALL_CURRENT_EVENT_TYPES = [
        self::PAYMENT_FAILED,
        self::PAYMENT_SUCCEEDED,
        self::PAYMENT_REFUND_INITIATED,
        self::PAYMENT_REFUNDED,
        self::PAYMENT_REFUND_FAILED,
        self::PAYMENT_CARD_VERIFIED,
        self::PAYMENT_AUTHORIZED,
        self::PAYMENT_VOIDED,
        self::SUBSCRIPTION_FAILED,
        self::SUBSCRIPTION_SUCCEEDED,
        self::PAYMENT_LINK_CREATE,
        self::PAYOUT_PROCESSED,
        self::PAYOUT_FAILED,
        self::EXPENSE_CREATE,
        self::EXPENSE_UPDATE,
        self::CARD_TRANSACTION_CREATE,
        self::CARD_TRANSACTION_UPDATE,
        self::DISPUTE_RECEIVED,
        self::DISPUTE_EVIDENCE_SUBMITTED,
        self::DISPUTE_WON,
        self::DISPUTE_LOST,
        self::DISPUTE_EXPIRED,
        self::DISPUTE_CLOSED,
        self::ACCOUNT_STATUS_UPDATED,
        self::MARKETPLACE_CONNECTION_PENDING,
        self::MARKETPLACE_CONNECTION_ACCEPTED,
        self::MARKETPLACE_CONNECTION_EXPIRED,
    ];

    /**
     * Map a legacy charge.* event name to its payment.* equivalent; any other name is returned unchanged.
     * Handy in a webhook handler that may receive either, e.g.
     * `switch (WebhookEvent::normalize($payload->event_type)) { case WebhookEvent::PAYMENT_SUCCEEDED: ... }`
     *
     * @param string $eventType
     * @return string
     */
    public static function normalize(string $eventType): string
    {
        if (strpos($eventType, 'charge.') === 0) {
            return 'payment.' . substr($eventType, strlen('charge.'));
        }

        return $eventType;
    }
}
