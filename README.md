# MamoPay

[![Latest Version on Packagist](https://img.shields.io/packagist/v/xplicit-dev/MamoPay.svg?style=flat-square)](https://packagist.org/packages/xplicit-dev/MamoPay) [![Total Downloads](https://img.shields.io/packagist/dt/xplicit-dev/MamoPay.svg?style=flat-square)](https://packagist.org/packages/xplicit-dev/MamoPay)

The MamoPay PHP library offers seamless integration with the MamoPay API for PHP-based applications, streamlining access and enhancing functionality.

## Requirements

PHP 7.4 or later, with the `curl` extension

## Installation

You can install the package via Composer:

```bash
composer require xplicit-dev/mamopay
```

# Getting Started

Obtain your API Key:

Log in to the MamoPay dashboard ([https://dashboard.mamopay.com/manage/developer](https://dashboard.mamopay.com/manage/developer))

and navigate to the Developer section to get your API key.

Instantiate MamoPay Client:

```php
use MamoPay\Api\MamoClient;


$client = (new MamoClient('API_KEY'));
```

For sandbox testing, pass 'true' as second parameter:

```php
$client = (new MamoClient('API_KEY',true));
```

The resources can be accessed via the `$client` object. All the methods invocations follow the following pattern

```php
// $client->class()->function() to access the API

//Example

$client->links()->get($linkId);
```

- Fetch Business Info:

```php
$client->me();
```

- Fetch Account Balances:

```php
$client->mybalance();
```

### Idempotency

Every write request (POST, PUT, PATCH, DELETE) accepts an optional `Idempotency-Key` header, so a request interrupted by a timeout can be retried without being processed twice. `withIdempotencyKey()` returns a copy of the client that sends the key on its write requests; the original client is unchanged. Use one key per operation:

```php
$response = $client->withIdempotencyKey('payout-' . $orderId)->payout()->issue($iban, 100, 'Acme');
```

A key can be used once per endpoint (kept for about 7 days). Sending it again after the first request succeeded, or while it is still running, returns `409` with `error_code` `IDEMPOTENCY_KEY_NOT_UNIQUE` and is not processed. See https://docs.mamopay.com/reference/idempotency

### Errors

On failure, methods return an object with `error = true`, `errorcode` (the HTTP status, or `0` when the request could not be sent) and `errormessage` (the decoded error body: `messages`, `error_code` and, for validation errors, `errors`). See https://docs.mamopay.com/reference/errors

# Supported Resources

- [Links](#links-section)
  - [Transaction](#transaction-section)
  - [Subscription](#subscription-section)
  - [Payout](#payout-section)
  - [Webhook](#webhook-section)
- [Recipient](#recipient-section)
- [Card](#card-section)
- [Invoice](#invoice-section)
- [Wallet (Apple Pay / Google Pay)](#wallet-section)
- [Marketplace](#marketplace-section)
- [Dispute](#dispute-section)
- [Expenses](#expenses-section)

### Use of Unlisted Resources

The MamoClient SDK allows you to utilize resources not listed within this package. This flexibility enables you to leverage any additional resources provided by the MamoPay API without constraints.

```php
use MamoPay\Api\MamoClient;

$client = (new MamoClient('API_KEY'));
$params = ['card_id' => $card_id, 'amount' => $amount, 'currency' => $currency];
$response = $client->httpClient->sendRequest('end_point',$params,HttpClient::METHOD_POST);
```

## Links <a name="links-section"></a>

The resource to generate vanilla and subscription payment links

- generate vanilla payment link:

see params here https://docs.mamopay.com/reference/post_links

```php
$params = ['is_widget' => true , 'save_card'=>true];

$response = $client->links()->create($title,$amount,$returnUrl,$params);

// subscription payment link (recommended): create the subscription first, then attach it
$subscription = $client->subscription()->create('monthly', 1);
$params = ['link_type' => 'inline', 'subscription_id' => $subscription->identifier];
$response = $client->links()->create($title,$amount,$returnUrl,$params);
```

this will return a \MamoPay\Api\Objects\PaymentLink object

refer: https://docs.mamopay.com/reference/payment-link-object

```php
$id = $response->id;

$payment_url = $response->payment_url;
```

Useful optional `$params` (see https://docs.mamopay.com/reference/post_links):

```php
$params = [
    // stop every email Mamo sends to the customer (send_customer_receipt is deprecated)
    'send_customer_comms' => false,
    // split each payment across up to 50 recipients (all items must use the same mode)
    'payout_shares' => [
        ['recipient_id' => 'REP-...', 'percentage_to_recipient' => 10, 'recipient_pays_fees' => false],
        // optional release_date holds this recipient's share until that day
        ['recipient_id' => 'REP-...', 'percentage_to_recipient' => 5, 'recipient_pays_fees' => false, 'release_date' => '2027-01-31'],
    ],
    // prefill the customer at checkout
    'email' => 'customer@example.com',
    'phone_number' => '+971500000000',
];
```

- Fetching all Payment Links (paginated):

```php
$client->links()->all($page, $perPage);
```

- Update Payment Link:

```php
$client->links()->update($linkID,$params);
```

- Delete Payment Link:

```php
$client->links()->delete($linkID);
```

- Fetch Payment Link Info:

```php
$client->links()->get($linkID);
```

## Transaction <a name="transaction-section"></a>

Initiate transactions by merchant (Merchant Initiated Transaction)

Merchant Initiated Transactions (MIT) allows a business to use card details, that were stored during previous transactions, to charge their customers.

```php
$charge = $client->transaction()->create($card_id,$amount);
```

this will return a \MamoPay\Api\Objects\TransactionInfo object

refer : https://docs.mamopay.com/reference/charge-object

```php
$chargeID = $charge->id;
```

- Fetch Transaction Info

```php
$client->transaction()->get($chargeID);
```

- Fetch all Transactions (optional filters: `start_date`, `end_date`, `link_identifier`, `order_by[field]`, `order_by[direction]`)

```php
$client->transaction()->all($page, $perPage, ['start_date' => '2026-01-01', 'order_by[direction]' => 'asc']);
```

- MIT options: `send_customer_comms`, `custom_data`, `external_id`, `hold_and_charge_later`, and `payouts_share` to split this payment with a recipient

```php
$client->transaction()->create($card_id, $amount, 'AED', [
    'hold_and_charge_later' => true,
    'payouts_share' => ['recipient_id' => 'REP-...', 'percentage_to_recipient' => 20, 'recipient_pays_fees' => false],
]);
```

- Fetch Transaction Info (includes `refunds[]` breakdown and `max_refund_amount` on the returned TransactionInfo object)

```php
$client->transaction()->get($chargeID);
```

- Capture Payment - to capture an "On hold" payment

```php
$client->transaction()->capture($chargeId,$amount);
```

- Reverse Payment - to reverse an "On hold" payment

```php
$client->transaction()->reverse($chargeId);
```

- Refund Payment

```php
$client->transaction()->refund($chargeId,$amount);
```

## Subscription <a name="subscription-section"></a>

- Fetches all subscribers of subscription.

```php
$client->subscription()->all($subscriptionId);
```

- Fetches all subscription payments made against a Recurring Payment item.

```php
$client->subscription()->get($subscriptionId);
```

- Unsubscribe subscription

```php
$client->subscription()->unSubscribe($subscriptionId,$subscriberId);
```

- Cancels an existing recurring payment. This is NOT to unsubscribe a customer from a recurring payment that they have subscribed to. This deletes a previously created subscription for a business.

```php
$client->subscription()->cancelRecurring($subscriptionId);
```

- Create Subscription
Creates a subscription object that defines a billing schedule (frequency, interval, start/end date, etc). This only creates the subscription object; attach the returned subscription identifier to a payment link using the `subscription_id` attribute on the Links create/update APIs.

```php
$response = $client->subscription()->create($frequency,$frequency_interval,$end_date,$payment_quantity,$weekly_start_day,$monthly_start_date);

// frequency: 'daily', 'weekly', 'monthly', 'annually', 'test' (daily and test are sandbox-only)
// e.g. monthly subscription starting on the 5th:
$response = $client->subscription()->create('monthly', 1, '', null, '', 5);

$subscriptionId = $response->id;
```

- Change Customer Subscription
Upgrades a subscriber from their current subscription to a target subscription without re-entering card details. Prorates and charges the difference against the target plan's payment link.

```php
$client->subscription()->changeCustomerSubscription($subscriptionId,$subscriberId,$targetSubscriptionId);
```

## Payout <a name="payout-section"></a>

- Fetch all Disbursements

```php
$client->payout()->all();

// with pagination (documented query params page / per_page)
$client->payout()->all($page, $perPage);
```

Issue Disbursements

- Allows the issuance of disbursement

```php
$client->payout()->issue($account_no, $amount, $first_name, $last_name = '', $reason = '', $transfer_method = 'BANK_ACCOUNT');

// pay out to a saved recipient instead of raw bank details (optional trailing params)
$client->payout()->issue(null, $amount, '', '', $reason, 'BANK_ACCOUNT', $recipient_id);
```

- Allows the issuance of disbursements in bulk

```php
<?php
use MamoPay\Api\Objects\Disbursement;

$client = (new MamoClient());

$disbursement[0] = (new Disbursement())->set([
'account' => 'AE080200000123223333121',
'amount' => 10,
'first_name_or_business_name' => 'John',
'last_name' => 'Doe',
]);

$disbursement[1] = (new Disbursement())->set([
'account' => 'AE080200000123223333121',
'amount' => 20.5,
'first_name_or_business_name' => 'John',
'last_name' => 'Doe',
'reason' => 'refund for lorem ipsum',
]);

// payouts to saved recipients can also be issued in bulk via the recipient_id property
$disbursement[2] = (new Disbursement())->set([
'recipient_id' => 'REP-6BB7CA8DC7',
'amount' => 15,
'reason' => 'payout to saved recipient',
]);

$disbursements = $client->payout()->issueMultiple($disbursement);
```

- Create International Payout
Initiates an international payout to an existing recipient (created via the Create Recipient API). The destination currency and corridor are determined by the recipient's bank details. Exactly one of `$source_amount` or `$destination_amount` must be provided - not both.

```php
$response = $client->payout()->createInternational($recipient_id,$reason,$source_amount,null,'description');

// an Idempotency-Key header is always sent; pass your own to control retries.
// $reason is one of the Payout::REASON_* constants; relationship is required for the India corridor.
$response = $client->payout()->createInternational($recipient_id,Payout::REASON_SUPPLIER_PAYMENT,$source_amount,null,'description','my-idempotency-key',RecipientInfo::RELATIONSHIP_SUPPLIER);
```

Retrying with a key whose first request succeeded returns `409 IDEMPOTENCY_KEY_NOT_UNIQUE` (not the original payout); look the payout up with `$client->payout()->all()` instead.

### Payout schedule & release dates

For split payments (`payout_shares`), recipients' balances are paid out to their bank accounts on your payout schedule (default: monthly on day 1, runs start 08:00 UAE time).

```php
use MamoPay\Api\Payout;

$client->payout()->schedule();                                    // frequency, day_of_week, day_of_month, next_payout_date
$client->payout()->updateSchedule(Payout::SCHEDULE_WEEKLY, 'monday');
$client->payout()->updateSchedule(Payout::SCHEDULE_MONTHLY, null, 15);
$client->payout()->updateSchedule(Payout::SCHEDULE_DAILY);
```

A `custom` schedule set up by Mamo can't be changed through the API.

- When will a recipient be paid for each order? Each row has `scheduled_payout_date`, `schedule_source` and `status`; `summary` is the next payout.

```php
$client->recipient()->scheduledPayouts($recipientId, $page, $perPage);
```

- Hold one payment's recipient shares until a date (e.g. after delivery), or release them with `null`. The payment's `payout_shares` are returned by `transaction()->get()`.

```php
$client->transaction()->updateReleaseDate($paymentId, '2027-01-31');
$client->transaction()->updateReleaseDate($paymentId, null);
```

## Webhook <a name="webhook-section"></a>

-Webhook registration for updates on one-off payment statuses and subscription payment statuses.

```php
$client->webhook()->create($uri,$events,$authHeader);
```

this will return \MamoPay\Api\Objects\WebhookInfo object

Mamo calls your endpoint with a test `POST` (body `{"ping":"pong"}`) before saving the webhook, so the URL must be publicly reachable and answer with a `2xx` status, otherwise registration fails with `422 Webhook is unreachable`.

- Authentication header (`auth_header`)

`auth_header` is an optional secret **you choose**. Mamo sends it back unchanged as the `Authorization` header on every delivery to your URL, including the registration ping, so your endpoint can reject requests that don't carry it.

1. Generate a random secret once and keep it in your config or environment (not in code):

```php
// run once, e.g. in a setup script or `php -r`
$authHeader = 'Bearer ' . bin2hex(random_bytes(32));
// store it, e.g. MAMO_WEBHOOK_AUTH="Bearer 3f9a...c41e" in your .env
```

Any string works. `Bearer <random>` is the format Mamo suggests. Don't use `<` or `>`: Mamo removes anything inside angle brackets, and leading/trailing spaces.

2. Register the webhook with it:

```php
$authHeader = getenv('MAMO_WEBHOOK_AUTH');

$response = $client->webhook()->create('https://example.com/mamo', WebhookEvent::ALL_CURRENT_EVENT_TYPES, $authHeader);
```

Calling `create()` again with the URL of an existing webhook replaces its `auth_header` with the one you send, or **clears it if you leave it out**, so always pass it. To rotate it, make your handler accept both the old and the new value, call `update()` with the new one, then drop the old value.

3. Check it in your webhook handler: see step 1 of the handler under *Verify a delivery* below.

- WebhookEvent class contain all event constants

The `charge.*` events were renamed to `payment.*`. Mamo dispatches both names for the same event, so subscribe to one or the other, not both. `ALL_EVENT_TYPES` is the legacy list (`charge.*` names, unchanged from v2.2.0); `ALL_CURRENT_EVENT_TYPES` has every current event with the `payment.*` names, including disputes, expenses, card transactions and marketplace events.

```php
use MamoPay\Api\Events\WebhookEvent;

// legacy list (charge.* names)
$response = $client->webhook()->create("https://example.com/mamo",WebhookEvent::ALL_EVENT_TYPES,$authHeader);

// every current event (payment.* names)
$response = $client->webhook()->create("https://example.com/mamo",WebhookEvent::ALL_CURRENT_EVENT_TYPES,$authHeader);

$response = $client->webhook()->create("https://example.com/mamo",[WebhookEvent::PAYMENT_SUCCEEDED,WebhookEvent::PAYMENT_FAILED],$authHeader);

$webhookId = $response->id;

// Returned only once, when the webhook is created. Store it securely.
$signingSecret = $response->signing_secret;
```

- Verify a delivery

Check both the `Authorization` header (your `auth_header`) and the `Mamo-Signature` header (HMAC-SHA256 of the raw body, keyed with `signing_secret`). The registration ping `{"ping":"pong"}` carries your `auth_header` but is never signed, so answer it with `200` after the `Authorization` check. Webhooks created before signing was introduced (2026-10-26) have no `signing_secret`; for those, the `auth_header` check is the only one available (or delete and re-create the webhook to get a secret).

```php
use MamoPay\Api\Events\WebhookEvent;
use MamoPay\Api\Webhook;

$authHeader    = getenv('MAMO_WEBHOOK_AUTH');           // the auth_header you registered
$signingSecret = getenv('MAMO_WEBHOOK_SIGNING_SECRET'); // signing_secret from create()

$rawBody = file_get_contents('php://input');

// 1. Authorization header must match your auth_header (constant-time comparison).
//    Some Apache/FastCGI setups strip Authorization from $_SERVER; fall back to the alternatives.
$received = $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? (function_exists('getallheaders') ? (array_change_key_case(getallheaders())['authorization'] ?? '') : '');

if (! hash_equals($authHeader, trim($received))) {
    http_response_code(401);
    exit;
}

// 2. The registration ping is not signed: acknowledge it.
if (json_decode($rawBody, true) === ['ping' => 'pong']) {
    http_response_code(200);
    exit;
}

// 3. Every event delivery to a signed webhook must carry a valid Mamo-Signature.
if (! Webhook::verifySignature($rawBody, $_SERVER['HTTP_MAMO_SIGNATURE'] ?? null, $signingSecret)) {
    http_response_code(401);
    exit;
}

http_response_code(200); // reply 2xx quickly; Mamo retries non-2xx up to 5 times

$event = json_decode($rawBody);
switch (WebhookEvent::normalize($event->event_type)) { // maps legacy charge.* names to payment.*
    case WebhookEvent::PAYMENT_SUCCEEDED:
        // ...
        break;
}
```

- Fetches all registered webhooks for a given business

```php
$client->webhook()->all();
```

- update webhook details (pass `null` to keep the current URL or event list; the event list sent replaces the current one)

```php
$client->webhook()->update($webhookId,"https://example.com/mamo",WebhookEvent::ALL_CURRENT_EVENT_TYPES,$authHeader);

$client->webhook()->update($webhookId,null,[WebhookEvent::PAYMENT_SUCCEEDED]);
```

- Delete a registered webhook

```php
$client->webhook()->delete($webhookId);
```

- Delete all registered webhooks

```php
$client->webhook()->deleteAll();
```

## Recipient-section <a name="recipient-section"></a>

- Fetches all Recipients.

```php
$client->recipient()->all();
```

- Create Recipient
Allows a user to create recipient.

```php
$recipient = (new RecipientInfo())->set([
    'recipient_type' => RecipientInfo::RECIPIENT_TYPE_INDIVIDUAL,
    'first_name' => 'John',
    'last_name' => 'Doe',
    'email' => 'john.doe@example.com',
    'relationship' => RecipientInfo::RELATIONSHIP_CUSTOMER,
    'eid_number' => '784-XXXX-XXXXXXX-0',
    'nationality' => 'ARE',             // ISO 3166-1 alpha-3
    'date_of_birth' => '1990-01-31',    // YYYY-MM-DD
    'phone_number' => '+971500000000',  // required for some corridors
    'address' => (new Address())->set([
        'address_line1' => '123 Main Street',
        'address_line2' => 'Apt 4B',
        'city' => 'Dubai',
        'state' => 'AE',
        'country' => 'AE'
    ]),
    'bank' => (new Bank())->set([
        'iban' => 'AE080200000123223333121',
        'account_number' => '123223333121',
        'name' => 'ABC Bank',
        'bic_code' => 'ABCDUAE123',
        'address' => 'XYZ Bank Tower, Dubai',
        'country' => 'AE'
    ])
]);

$client->recipient()->create($recipient)

this will return a \MamoPay\Api\Objects\RecipientInfo object
```

- Update Recipient
Allows a user to update recipient details.


```php
$recipient = (new RecipientInfo())->set([
    'recipient_type' => RecipientInfo::RECIPIENT_TYPE_INDIVIDUAL,
    'first_name' => 'John',
    'last_name' => 'Doe',
    'email' => 'john.doe@example.com',
    'relationship' => RecipientInfo::RELATIONSHIP_CUSTOMER,
    'eid_number' => '784-XXXX-XXXXXXX-0',
    'nationality' => 'ARE',             // ISO 3166-1 alpha-3
    'date_of_birth' => '1990-01-31',    // YYYY-MM-DD
    'phone_number' => '+971500000000',  // required for some corridors
    'address' => (new Address())->set([
        'address_line1' => '123 Main Street',
        'address_line2' => 'Apt 4B',
        'city' => 'Dubai',
        'state' => 'AE',
        'country' => 'AE'
    ]),
    'bank' => (new Bank())->set([
        'iban' => 'AE080200000123223333121',
        'account_number' => '123223333121',
        'name' => 'ABC Bank',
        'bic_code' => 'ABCDUAE123',
        'address' => 'XYZ Bank Tower, Dubai',
        'country' => 'AE'
    ])
]);

$client->recipient()->update($recipientID,$recipient);

this will return a \MamoPay\Api\Objects\RecipientInfo object

recipientID is the recipient identifier returned when creating a recipient.

```

- Fetch Recipient
Allows a user to fetch recipient details.

```php
$client->recipient()->get($recipientID)

```

- Delete Recipient
Allows a user to delete recipient.

```php
$client->recipient()->delete($recipientID);
```

- Fetch Recipient Balance
Fetches the real-time balance of a recipient's ledger. Recipients accumulate balance from payouts_share splits on payments, and the balance is deducted when a payout is issued to the recipient.

```php
$client->recipient()->balance($recipientID);
```

- Validate IBAN
Validates a UAE IBAN and returns the bank it belongs to. Always returns 200 OK for a well-formed request - an invalid IBAN is reflected by `valid: false` in the response with an `errors` array, not by an error response.

```php
$response = $client->recipient()->validateIban('AE070331234567890123456');

// $response->valid, $response->bank_name, $response->bic_code (or $response->errors when invalid)
```


## Card Section <a name="card-section"></a>
Create Partner Card (original endpoint, `POST /vcc_cards`)
Mamo now calls these cards (formerly "Virtual Corporate Cards") Partner cards. `card()->create()` issues the same card as `card()->createPartnerCard()` below, which returns more of the card and is the one Mamo recommends for new integrations; both are listed by `listPartnerCards()`.

Parms : 

amount
The amount on the VCC card. The value can not exceed the card balance.

email
Cardholder’s email address. Card holder must be completed KYC.

booking_id
Booking reference in case the card will be used for a 1 time booking.

verification_email
The email address that will be used for verification purposes.

```php
 $client->card()->create(float $amount, string $email, string $booking_id='', string $verification_email = '', array $params = []);
 ```

Partner Cards
These APIs allow you to issue and manage virtual partner cards with specific limits and controls for your business partners. Available upon request for a tailored integration.

- Create Partner Card

```php
$response = $client->card()->createPartnerCard($amount,$email,$booking_id,$verification_email,$transactions_limit);
```

- Get Partner Cards List (paginated)

```php
$client->card()->listPartnerCards($page, $perPage);
```

- Get Partner Card Details

```php
$client->card()->getPartnerCard($identifier);
```

- Update Partner Card (update the amount limit of an active card)

```php
$client->card()->updatePartnerCard($identifier,$amount);
```

- Cancel Partner Card (only active cards can be cancelled)

```php
$client->card()->cancelPartnerCard($identifier);
```

- Get Partner Card Transactions (paginated)

```php
$client->card()->listPartnerCardTransactions($identifier,$page, $perPage);
```

- Get Partner Card Transaction Details

```php
$client->card()->getPartnerCardTransaction($identifier,$transaction_identifier);
```

Card Transactions & Expenses

- Fetching Card Transactions (all transactions for cards, paginated)

```php
$client->card()->transactions($page, $perPage);
```

- Fetch Card Transaction Details

```php
$client->card()->getTransaction($transactionId);
```

- Update Expense (description, invoice number, status: incomplete / pending_review / ready / synced)

```php
$client->card()->updateExpense($expenseId,$invoice_number,$description,$status);
```

- Fetching Expense Receipts (paginated)

```php
$client->card()->expenseReceipts($page, $perPage);
```

- Fetch Expense Receipt Details

```php
$client->card()->getExpenseReceipt($identifier);
```

- List cards (corporate debit/credit cards; Partner cards are listed by `listPartnerCards()`)

```php
$client->card()->list($page, $perPage, $search, $cardHolderIds, ['active', 'frozen'], ['virtual']);
```

- Reveal Partner card details, for any Partner card (encrypted `pan` and `cvv`; never log or store them)

```php
$client->card()->reveal($cardId, $sessionId);
```

- Create card reroute / Authorize card payment (available on request in production)

```php
$client->card()->createReroute($cardId, $savedCardId);
$client->card()->authorizePayment($cardPlatformId, 100, 'AED');
```

## Invoice <a name="invoice-section"></a>

Create Invoice - API to create and send an invoice to a customer via email.

```php
$response = $client->invoice()->create(
    amount: 100.00,
    email: 'customer@example.com',
    amount_currency: 'AED',
    description: 'Consulting services',
    customer_type: 'individual',  // required: individual (default) or business
    first_name: 'Sara',           // required
    last_name: 'Ali',             // required
);

// other documented options: phone_number, vat_enabled,
// plus via $params: additional_heading, additional_details, additional_cc_emails,
// include_external_id, external_id, processing_fee_percentage, processing_fee_amount,
// and for business customers: business_name, address, city, country, uae_tax_reference_number

$invoiceId = $response->id;
```

## Wallet (Apple Pay / Google Pay) <a name="wallet-section"></a>

Exchange a wallet payment token from your own checkout for a single-use token, then charge it against a payment link. The amount, currency and customer come from the link, so create it with a fixed `amount` and the customer's `email`.

```php
// Apple Pay: the paymentData object from the Apple Pay sheet
$token = $client->wallet()->applePayToken($applePayPaymentData);
$payment = $client->transaction()->chargeApplePay($paymentLinkId, $token->token, $customerIp);

// Google Pay: paymentData.paymentMethodData.tokenizationData.token (JSON string or decoded)
$token = $client->wallet()->googlePayToken($googlePayToken);
$payment = $client->transaction()->chargeGooglePay($paymentLinkId, $token->token);
```

- Native Apple Pay in an iOS app: set up the Apple Pay Payment Processing Certificate first

```php
// 1. Create a signing request (valid 24 hours) and save it as a .csr file
$csr = $client->wallet()->createApplePayCertificateSigningRequest();
file_put_contents('mamo.csr', $csr->content);

// 2. In your Apple Developer account: merchant identifier > Apple Pay Payment Processing Certificate >
//    Create Certificate, upload mamo.csr, download apple_pay.cer

// 3. Upload the certificate (the PEM + base64 conversion is done for you)
$certificate = $client->wallet()->uploadApplePayCertificateFile('/path/to/apple_pay.cer');
```

## Marketplace <a name="marketplace-section"></a>

Seller-led marketplace: create payment links on connected sellers' Mamo accounts and earn a commission. Must be enabled for your account (otherwise `403 FORBIDDEN_ACCESS`).

```php
$client->marketplace()->requestConnection('seller@example.com');

$connections = $client->marketplace()->connections('accepted', $page, $perPage);
$sellerId = $connections->data[0]->seller->identifier; // MER-...

$link = $client->marketplace()->createLink($sellerId, 'Order #1001', [
    'amount' => 250,
    'payouts_share' => ['percentage_to_recipient' => 10, 'recipient_pays_fees' => false],
]);

// Payments on links you created for sellers (each includes a `seller` block)
$client->marketplace()->payments(['seller_identifier' => $sellerId, 'status' => 'captured'], $page, $perPage);
$client->marketplace()->getPayment($paymentId);

// Refund: shared with the seller in the ratio of the original split (you return your commission on the refunded part)
$client->marketplace()->refundPayment($paymentId, 50);
```

Your own registered webhooks also receive `payment.*` and `dispute.*` events for payments on links you created for sellers; the payload carries a `seller` block identifying whose payment it is.

## Dispute <a name="dispute-section"></a>

```php
$client->dispute()->all($page, $perPage);
$client->dispute()->get($paymentId);
```

## Expenses <a name="expenses-section"></a>

```php
$expenses = $client->expense();

$expenses->categories('travel');                               // List expense categories
$expenses->searchTransactions('2026-01-01', '2026-01-31');      // Search expense transactions
$expenses->getTransaction($transactionId);                      // CTX-... or EXP-...
$expenses->updateTransaction($transactionId, [
    'category_identifier' => $categoryId,
    'vendor_identifier' => $vendorId,
    'status' => \MamoPay\Api\Expenses::STATUS_PENDING_REVIEW,
]);

// Accounting lookups (optionally scoped to a transaction, filtered by name)
$expenses->vendors($transactionId, 'acme');
$expenses->taxRates();
$expenses->expenseAccounts();
$expenses->paymentAccounts();

// Receipts: PNG, JPG, HEIC, WebP or PDF, up to 10 MB each and 5 per request
$expenses->uploadReceipts($transactionId, ['/path/to/receipt.pdf']);
$expenses->deleteReceipt($transactionId, $receiptId);

$expenses->update($expenseId, ['vat_amount' => 5.25]);         // PATCH /expenses/{id}
```




<!-- ### Changelog
Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.
## Contributing
Please see [CONTRIBUTING](CONTRIBUTING.md) for details. -->

## Testing

Unit tests run offline (no API key required):

```bash
composer install
vendor/bin/phpunit --testsuite Unit
```

Integration tests hit the live Mamo sandbox. Provide your sandbox API key via environment variables:

```bash
export MAMO_API_KEY="your-sandbox-key"
export MAMO_SANDBOX=true            # false for production keys
export MAMO_RUN_INTEGRATION=1       # integration tests skip without this
export MAMO_WEBHOOK_URL="https://your-public-endpoint/hook"   # optional; must be publicly reachable

vendor/bin/phpunit --testsuite Integration
```

Run everything with `vendor/bin/phpunit`. The webhook test uses `MAMO_WEBHOOK_URL` (defaults to https://httpbin.org/post) — point it at a reachable endpoint (e.g. an ngrok tunnel) so the sandbox's reachability validation passes.

### Security

If you discover any security related issues, please email anaspk144@gmail.com instead of using the issue tracker.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
