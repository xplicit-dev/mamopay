# Changelog

## 2.3.1

Re-release of 2.3.0 with no code changes. Packagist had indexed the 2.3.0 tag before it was moved to a rewritten commit and kept the earlier commit, so its 2.3.0 no longer matched the repository. Use 2.3.1.

## 2.3.0

Brings the client in line with the Mamo API changelog (https://docs.mamopay.com/changelog).

### Added

- **Idempotency keys on every write request**: `$client->withIdempotencyKey($key)` returns a client copy that sends `Idempotency-Key` on POST/PUT/PATCH/DELETE.
- **Wallets**: `wallet()->applePayToken()` / `googlePayToken()` (`POST /apple_pay/tokens`, `POST /google_pay/tokens`) and `transaction()->chargeApplePay()` / `chargeGooglePay()` (`POST /payments` with `payment_link_id` + wallet token).
- **Seller-led marketplace**: `marketplace()->requestConnection()`, `connections()`, `createLink()` (`/marketplace_connections`, `/marketplace/links`).
- **Disputes**: `dispute()->all()`, `get()` (`/disputes`).
- **Expenses**: new `expense()` resource with `categories()`, `searchTransactions()`, `getTransaction()`, `updateTransaction()`, `vendors()`, `taxRates()`, `expenseAccounts()`, `paymentAccounts()`, `uploadReceipts()` (multipart), `deleteReceipt()`, `update()`, `receipts()`, `getReceipt()`.
- **Cards**: `card()->list()` (`GET /cards`), `reveal()` (`POST /vcc_cards/{id}`), `createReroute()`, `authorizePayment()`.
- **Signed webhooks**: `Webhook::verifySignature($rawBody, $signature, $signingSecret)` for the `Mamo-Signature` header; `signing_secret` documented on create.
- **Webhook events**: `payment.*` (incl. `payment.voided`), `expense.*`, `card_transaction.*`, `dispute.*`, `account.status_updated`, `marketplace_connection.*`; `WebhookEvent::ALL_CURRENT_EVENT_TYPES` (every current event, `payment.*` names), `PAYMENT_EVENT_TYPES` and `WebhookEvent::normalize()`. `ALL_EVENT_TYPES` is unchanged (legacy `charge.*` list).
- `links()->all($page, $perPage)` pagination; `Payout::createInternational()` `$relationship` argument and `Payout::REASON_*` constants.
- Recipient fields: `nationality`, `date_of_birth`, `phone_number`, `identity_document_type`, `business_registration_number`, `id`; bank `sort_code`, `routing_number`, `account_type`; new relationship constants.
- `card()->updateExpense()` accepts extra fields (`expense_category_identifier`, `vat_amount`, ...) via a new `$params` argument.
- `HttpClient::sendMultipartRequest()`; list values in query filters are sent as repeated `key[]=` pairs.
- Docs: `docs/` synced with docs.mamopay.com, including the API changelog under `docs/changelog/`.

### Changed

- `webhook()->update()`: `$uri` and `$enabled_events` are optional (pass `null` to keep them).
- `invoice()->create()`: `$customer_type` defaults to `individual` (the API now requires `customer_type`, `first_name` and `last_name`).
- `createInternational()` uses the client's idempotency key, if set, before generating one.
- Minimum PHP version stated as 7.4 (already required by typed properties); nullable parameters are now explicit, avoiding PHP 8.4 deprecation notices.

### Fixed

- A cURL failure crashed with "Cannot use object of type stdClass as array"; it now returns the error object (`errorcode` 0).
- `recipient()->create()` / `update()` ignored `$params`; they are now merged into the request.
- `recipient()->all($params)` dropped its pagination params; they are now sent as query parameters.
- `payout()->get()` requested `/payouts//{id}`.
- `card()->create()` sent empty `booking_id` / `verification_email` strings.
