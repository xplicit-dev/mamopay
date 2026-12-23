<?php

namespace MamoPay\Api\Tests\Unit;

use MamoPay\Api\Events\WebhookEvent;
use MamoPay\Api\MamoClient;
use MamoPay\Api\Objects\Bank;
use MamoPay\Api\Objects\RecipientInfo;
use MamoPay\Api\Tests\RecordingHttpClient;
use MamoPay\Api\Tests\TestCase;
use MamoPay\Api\Webhook;

/**
 * Offline tests of the request each resource method sends (verb, path, query, body, headers),
 * checked against docs.mamopay.com.
 */
class EndpointsTest extends TestCase
{
    private RecordingHttpClient $http;
    private MamoClient $client;

    protected function setUp(): void
    {
        $this->http = new RecordingHttpClient();
        $this->client = new MamoClient('test-key');
        $this->client->httpClient = $this->http;
    }

    // --- HttpClient ---------------------------------------------------------------------------

    public function testIdempotencyKeyIsScopedToReturnedClientAndWriteRequests()
    {
        $scoped = $this->client->withIdempotencyKey('key-123');

        $scoped->links()->create('Order 1', 10);
        $this->assertSame('key-123', $scoped->httpClient->lastHeader('Idempotency-Key'));

        $scoped->links()->get('MB-LINK-1');
        $this->assertNull($scoped->httpClient->lastHeader('Idempotency-Key'), 'GET must not carry the key');

        $this->client->links()->create('Order 2', 10);
        $this->assertNull($this->http->lastHeader('Idempotency-Key'), 'original client must be unchanged');
    }

    public function testExplicitIdempotencyHeaderWins()
    {
        $scoped = $this->client->withIdempotencyKey('scoped');
        $scoped->httpClient->sendRequest('/payouts', [], 'POST', [], ['Idempotency-Key: explicit']);

        $keys = array_values(array_filter($scoped->httpClient->last()['headers'], function ($h) {
            return stripos($h, 'Idempotency-Key:') === 0;
        }));
        $this->assertSame(['Idempotency-Key: explicit'], $keys);
    }

    public function testCurlFailureReturnsErrorObjectInsteadOfCrashing()
    {
        $this->http->queueResponse(0, false, 'Could not resolve host');

        $result = $this->client->me();

        $this->assertTrue($result->error);
        $this->assertSame(0, $result->errorcode);
        $this->assertSame('Could not resolve host', $result->errormessage);
    }

    public function testApiErrorAndSuccessResults()
    {
        $this->http->queueResponse(409, '{"error_code":"IDEMPOTENCY_KEY_NOT_UNIQUE"}');
        $error = $this->client->me();
        $this->assertTrue($error->error);
        $this->assertSame(409, $error->errorcode);
        $this->assertSame('IDEMPOTENCY_KEY_NOT_UNIQUE', $error->errormessage->error_code);

        $this->http->queueResponse(201, '{"id":"X"}');
        $this->assertSame('X', $this->client->me()->id);
    }

    public function testRateLimitRetryDoesNotDuplicateHeaders()
    {
        $this->http->queueResponse(429, '')->queueResponse(200, '{}');

        $this->client->links()->create('t', 1);

        $this->assertCount(2, $this->http->requests);
        $contentTypes = array_filter($this->http->last()['headers'], function ($h) {
            return stripos($h, 'Content-Type:') === 0;
        });
        $this->assertCount(1, $contentTypes);
    }

    public function testArrayQueryParamsAreRepeated()
    {
        $this->client->card()->list(2, null, 'travel', [], ['active', 'frozen'], ['virtual']);

        $this->assertSame('GET', $this->http->last()['method']);
        $this->assertSame('/cards?page=2&search=travel&statuses[]=active&statuses[]=frozen&types[]=virtual', $this->http->lastPath());
    }

    // --- Wallets & payments -------------------------------------------------------------------

    public function testApplePayToken()
    {
        $this->client->wallet()->applePayToken(['data' => 'abc', 'header' => ['ephemeralPublicKey' => 'k']]);

        $this->assertSame('POST', $this->http->last()['method']);
        $this->assertSame('/apple_pay/tokens', $this->http->lastPath());
        $this->assertSame(['token_data' => ['data' => 'abc', 'header' => ['ephemeralPublicKey' => 'k']]], $this->http->lastJson());
    }

    public function testGooglePayTokenAcceptsJsonString()
    {
        $this->client->wallet()->googlePayToken('{"signature":"s","signedMessage":"m","protocolVersion":"ECv2"}');

        $this->assertSame('/google_pay/tokens', $this->http->lastPath());
        $this->assertSame(['token_data' => ['signature' => 's', 'signedMessage' => 'm', 'protocolVersion' => 'ECv2']], $this->http->lastJson());
    }

    public function testWalletCharges()
    {
        $this->client->transaction()->chargeApplePay('MB-LINK-1', 'tok_apple', '1.2.3.4');
        $this->assertSame('/payments/', $this->http->lastPath());
        $this->assertSame(['payment_link_id' => 'MB-LINK-1', 'apple_pay_token' => 'tok_apple', 'payment_ip' => '1.2.3.4'], $this->http->lastJson());

        $this->client->transaction()->chargeGooglePay('MB-LINK-1', 'tok_google');
        $this->assertSame(['payment_link_id' => 'MB-LINK-1', 'google_pay_token' => 'tok_google'], $this->http->lastJson());
    }

    public function testLinksListIsPaginated()
    {
        $this->client->links()->all(3, 50);
        $this->assertSame('/links/?page=3&per_page=50', $this->http->lastPath());

        $this->client->links()->all();
        $this->assertSame('/links/', $this->http->lastPath());
    }

    // --- Marketplace & disputes ---------------------------------------------------------------

    public function testMarketplaceEndpoints()
    {
        $this->client->marketplace()->requestConnection('seller@example.com');
        $this->assertSame('/marketplace_connections', $this->http->lastPath());
        $this->assertSame(['email' => 'seller@example.com'], $this->http->lastJson());

        $this->client->marketplace()->connections('accepted', 1);
        $this->assertSame('GET', $this->http->last()['method']);
        $this->assertSame('/marketplace_connections?status=accepted&page=1', $this->http->lastPath());

        $this->client->marketplace()->createLink('MER-1', 'Sofa', ['amount' => 100, 'payouts_share' => ['percentage_to_recipient' => 10]]);
        $this->assertSame('/marketplace/links', $this->http->lastPath());
        $this->assertSame(
            ['seller_identifier' => 'MER-1', 'title' => 'Sofa', 'amount' => 100, 'payouts_share' => ['percentage_to_recipient' => 10]],
            $this->http->lastJson()
        );
    }

    public function testDisputeEndpoints()
    {
        $this->client->dispute()->all(1, 20);
        $this->assertSame('/disputes?page=1&per_page=20', $this->http->lastPath());

        $this->client->dispute()->get('PAY-A1B2C3');
        $this->assertSame('GET', $this->http->last()['method']);
        $this->assertSame('/disputes/PAY-A1B2C3', $this->http->lastPath());
    }

    // --- Expenses -----------------------------------------------------------------------------

    public function testExpenseLookups()
    {
        $expenses = $this->client->expense();

        $expenses->categories('travel');
        $this->assertSame('/expense_categories?query=travel', $this->http->lastPath());

        $expenses->vendors('CTX-1', 'acme', 2, 10);
        $this->assertSame('/expense_transactions/accounting/vendors?transaction_id=CTX-1&search=acme&page=2&per_page=10', $this->http->lastPath());
        $expenses->taxRates();
        $this->assertSame('/expense_transactions/accounting/tax_rates', $this->http->lastPath());
        $expenses->expenseAccounts();
        $this->assertSame('/expense_transactions/accounting/expense_accounts', $this->http->lastPath());
        $expenses->paymentAccounts();
        $this->assertSame('/expense_transactions/accounting/payment_accounts', $this->http->lastPath());
    }

    public function testExpenseTransactions()
    {
        $expenses = $this->client->expense();

        $expenses->searchTransactions('2026-01-01', null, 1, 100);
        $this->assertSame('POST', $this->http->last()['method']);
        $this->assertSame('/expense_transactions', $this->http->lastPath());
        $this->assertSame(['page' => 1, 'per_page' => 100, 'filters' => ['start_date' => '2026-01-01']], $this->http->lastJson());

        $expenses->searchTransactions();
        $this->assertSame('{}', $this->http->last()['body'], 'empty search must send a JSON object');

        $expenses->getTransaction('CTX-1');
        $this->assertSame('/expense_transactions/CTX-1', $this->http->lastPath());

        $expenses->updateTransaction('CTX-1', ['category_identifier' => 'CAT-1', 'vat_amount' => 5]);
        $this->assertSame('PATCH', $this->http->last()['method']);
        $this->assertSame(['category_identifier' => 'CAT-1', 'vat_amount' => 5], $this->http->lastJson());

        $expenses->deleteReceipt('EXP-1', 42);
        $this->assertSame('DELETE', $this->http->last()['method']);
        $this->assertSame('/expense_transactions/EXP-1/receipts/42', $this->http->lastPath());

        $expenses->update('EXP-1', ['vendor_identifier' => 'VEN-1']);
        $this->assertSame('PATCH', $this->http->last()['method']);
        $this->assertSame('/expenses/EXP-1', $this->http->lastPath());
    }

    public function testUploadReceiptsSendsRepeatedMultipartFileParts()
    {
        $dir = sys_get_temp_dir() . '/mamo-test-' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir . '/a.pdf', '%PDF-a');
        file_put_contents($dir . '/b.png', 'PNG-b');

        $scoped = $this->client->withIdempotencyKey('upload-1');
        try {
            $scoped->expense()->uploadReceipts('CTX-1', [$dir . '/a.pdf', $dir . '/b.png']);
        } finally {
            unlink($dir . '/a.pdf');
            unlink($dir . '/b.png');
            rmdir($dir);
        }

        $request = $scoped->httpClient->last();
        $this->assertSame('POST', $request['method']);
        $this->assertStringEndsWith('/expense_transactions/CTX-1/receipts', $request['url']);

        $contentType = $this->header($request, 'Content-Type');
        $this->assertMatchesRegularExpression('/^multipart\/form-data; boundary=(.+)$/', $contentType);
        $this->assertSame('upload-1', $this->header($request, 'Idempotency-Key'));

        $this->assertSame(2, substr_count($request['body'], 'name="files[]"'));
        $this->assertStringContainsString('filename="a.pdf"' . "\r\nContent-Type: application/pdf\r\n\r\n%PDF-a\r\n", $request['body']);
        $this->assertStringContainsString('filename="b.png"' . "\r\nContent-Type: image/png\r\n\r\nPNG-b\r\n", $request['body']);
        $this->assertStringEndsWith("--\r\n", $request['body']);
    }

    // --- Cards --------------------------------------------------------------------------------

    public function testVirtualCardEndpoints()
    {
        $cards = $this->client->card();

        $cards->create(500, 'user@example.com', '', '', ['card_name' => 'Travel', 'transactions_limit' => 3]);
        $this->assertSame('/vcc_cards', $this->http->lastPath());
        $this->assertSame(['amount' => 500, 'email' => 'user@example.com', 'card_name' => 'Travel', 'transactions_limit' => 3], $this->http->lastJson());

        $cards->reveal('CARD-1', 'sess-1');
        $this->assertSame('POST', $this->http->last()['method']);
        $this->assertSame('/vcc_cards/CARD-1', $this->http->lastPath());
        $this->assertSame(['session_id' => 'sess-1'], $this->http->lastJson());

        $cards->createReroute('CARD-1', 'SAVED-1');
        $this->assertSame('/cards/CARD-1/reroutes', $this->http->lastPath());
        $this->assertSame(['saved_card_id' => 'SAVED-1'], $this->http->lastJson());

        $cards->authorizePayment('PLAT-1', 100, 'USD');
        $this->assertSame('/cards/authorize_payment', $this->http->lastPath());
        $this->assertSame(['card_platform_id' => 'PLAT-1', 'amount' => 100, 'currency' => 'USD'], $this->http->lastJson());
    }

    public function testUpdateExpenseAcceptsNewFields()
    {
        $this->client->card()->updateExpense('EXP-1', 'INV-9', null, null, ['tax_rate_identifier' => 'TAX-1']);

        $this->assertSame('/expenses/EXP-1', $this->http->lastPath());
        $this->assertSame(['invoice_number' => 'INV-9', 'tax_rate_identifier' => 'TAX-1'], $this->http->lastJson());
    }

    // --- Payouts, recipients, webhooks, invoices -----------------------------------------------

    public function testPayoutGetHasNoDoubleSlash()
    {
        $this->client->payout()->get('PYT-1');
        $this->assertSame('/payouts/PYT-1', $this->http->lastPath());
    }

    public function testInternationalPayoutRelationshipAndIdempotencyKey()
    {
        $this->client->payout()->createInternational('REP-1', 'supplier_payment', '500.00', null, '', 'explicit-key', 'supplier');
        $this->assertSame('/international_payouts', $this->http->lastPath());
        $this->assertSame(['recipient_id' => 'REP-1', 'reason' => 'supplier_payment', 'relationship' => 'supplier', 'source_amount' => '500.00'], $this->http->lastJson());
        $this->assertSame('explicit-key', $this->http->lastHeader('Idempotency-Key'));

        $scoped = $this->client->withIdempotencyKey('scoped-key');
        $scoped->payout()->createInternational('REP-1', 'supplier_payment', '500.00');
        $this->assertSame('scoped-key', $scoped->httpClient->lastHeader('Idempotency-Key'));

        $this->client->payout()->createInternational('REP-1', 'supplier_payment', '500.00');
        $this->assertStringStartsWith('mamo-php-', $this->http->lastHeader('Idempotency-Key'));
    }

    public function testRecipientCreateMergesParamsAndSkipsUnsetFields()
    {
        $recipient = (new RecipientInfo())->set([
            'recipient_type' => RecipientInfo::RECIPIENT_TYPE_INDIVIDUAL,
            'relationship' => RecipientInfo::RELATIONSHIP_SUPPLIER,
            'bank' => (new Bank())->set(['iban' => 'AE070000000000000000038', 'account_type' => Bank::ACCOUNT_TYPE_CURRENT]),
            'nationality' => 'ARE',
        ]);

        $this->client->recipient()->create($recipient, ['date_of_birth' => '1990-01-31']);

        $this->assertSame('/recipients', $this->http->lastPath());
        $this->assertSame([
            'recipient_type' => 'individual',
            'relationship' => 'supplier',
            'nationality' => 'ARE',
            'bank' => ['iban' => 'AE070000000000000000038', 'account_type' => 'cacc'],
            'date_of_birth' => '1990-01-31',
        ], $this->http->lastJson());
    }

    public function testRecipientListSendsPaginationAsQuery()
    {
        $this->client->recipient()->all(['page' => 2, 'per_page' => 100]);

        $this->assertSame('GET', $this->http->last()['method']);
        $this->assertSame('/recipients?page=2&per_page=100', $this->http->lastPath());
    }

    public function testWebhookUpdateFieldsAreOptional()
    {
        $this->client->webhook()->update('MPB-WH-1', null, [WebhookEvent::PAYMENT_VOIDED]);
        $this->assertSame('PATCH', $this->http->last()['method']);
        $this->assertSame(['enabled_events' => ['payment.voided']], $this->http->lastJson());

        $this->client->webhook()->update('MPB-WH-1', null, null, 'secret');
        $this->assertSame(['auth_header' => 'secret'], $this->http->lastJson());

        $this->client->webhook()->update('MPB-WH-1');
        $this->assertSame('{}', $this->http->last()['body']);
    }

    public function testInvoiceDefaultsCustomerTypeToIndividual()
    {
        $this->client->invoice()->create(100, 'c@example.com', 'AED', '', 'individual', 'Ali', 'Khan');
        $this->assertSame('individual', $this->http->lastJson()['customer_type']);

        $this->client->invoice()->create(100, 'c@example.com');
        $this->assertSame('individual', $this->http->lastJson()['customer_type']);
    }

    // --- Webhook signature & events -----------------------------------------------------------

    public function testVerifySignature()
    {
        $body = '{"event_type":"payment.succeeded","id":"PAY-1"}';
        $secret = str_repeat('ab', 32);
        $signature = hash_hmac('sha256', $body, $secret);

        $this->assertTrue(Webhook::verifySignature($body, $signature, $secret));
        $this->assertTrue(Webhook::verifySignature($body, strtoupper($signature), $secret));
        $this->assertFalse(Webhook::verifySignature($body . ' ', $signature, $secret));
        $this->assertFalse(Webhook::verifySignature($body, null, $secret));
        $this->assertFalse(Webhook::verifySignature($body, '', $secret));
        $this->assertFalse(Webhook::verifySignature($body, $signature, 'wrong-secret'));
    }

    public function testWebhookEvents()
    {
        $this->assertSame('payment.succeeded', WebhookEvent::normalize('charge.succeeded'));
        $this->assertSame('payment.voided', WebhookEvent::normalize(WebhookEvent::CHARGE_VOIDED));
        $this->assertSame('dispute.won', WebhookEvent::normalize('dispute.won'));

        // ALL_EVENT_TYPES is the legacy v2.2.0 list, unchanged
        $this->assertSame([
            'charge.failed', 'charge.succeeded', 'charge.refund_initiated', 'charge.refunded',
            'charge.refund_failed', 'charge.card_verified', 'charge.authorized',
            'subscription.failed', 'subscription.succeeded', 'payment_link.create',
            'payout.processed', 'payout.failed',
        ], WebhookEvent::ALL_EVENT_TYPES);

        // ALL_CURRENT_EVENT_TYPES has every current event, without the charge.* aliases
        foreach (WebhookEvent::ALL_CURRENT_EVENT_TYPES as $event) {
            $this->assertStringStartsNotWith('charge.', $event);
        }
        $this->assertSame(WebhookEvent::ALL_CURRENT_EVENT_TYPES, array_values(array_unique(WebhookEvent::ALL_CURRENT_EVENT_TYPES)));
        $this->assertCount(27, WebhookEvent::ALL_CURRENT_EVENT_TYPES);
        $this->assertEmpty(array_diff(WebhookEvent::PAYMENT_EVENT_TYPES, WebhookEvent::ALL_CURRENT_EVENT_TYPES));
        $normalizedLegacy = array_map([WebhookEvent::class, 'normalize'], WebhookEvent::ALL_EVENT_TYPES);
        $this->assertEmpty(array_diff($normalizedLegacy, WebhookEvent::ALL_CURRENT_EVENT_TYPES));
    }

    // --- v2.4.0: payout schedule, release dates, marketplace payments, Apple Pay certificates ------

    public function testPayoutSchedule()
    {
        $this->client->payout()->schedule();
        $this->assertSame('GET', $this->http->last()['method']);
        $this->assertSame('/payouts/schedule', $this->http->lastPath());

        $this->client->payout()->updateSchedule(\MamoPay\Api\Payout::SCHEDULE_WEEKLY, 'monday');
        $this->assertSame('PATCH', $this->http->last()['method']);
        $this->assertSame('/payouts/schedule', $this->http->lastPath());
        $this->assertSame(['frequency' => 'weekly', 'day_of_week' => 'monday'], $this->http->lastJson());

        $this->client->payout()->updateSchedule(\MamoPay\Api\Payout::SCHEDULE_MONTHLY, null, 15);
        $this->assertSame(['frequency' => 'monthly', 'day_of_month' => 15], $this->http->lastJson());

        $this->client->payout()->updateSchedule(\MamoPay\Api\Payout::SCHEDULE_DAILY);
        $this->assertSame(['frequency' => 'daily'], $this->http->lastJson(), 'unused day fields must not be sent');
    }

    public function testRecipientScheduledPayouts()
    {
        $this->client->recipient()->scheduledPayouts('REP-1', 2, 50);
        $this->assertSame('GET', $this->http->last()['method']);
        $this->assertSame('/recipients/REP-1/scheduled_payouts?page=2&per_page=50', $this->http->lastPath());

        $this->client->recipient()->scheduledPayouts('REP-1');
        $this->assertSame('/recipients/REP-1/scheduled_payouts', $this->http->lastPath());
    }

    public function testUpdateReleaseDate()
    {
        $this->client->transaction()->updateReleaseDate('PAY-1', '2026-12-31');
        $this->assertSame('PATCH', $this->http->last()['method']);
        $this->assertSame('/payments/PAY-1/payouts_share', $this->http->lastPath());
        $this->assertSame(['release_date' => '2026-12-31'], $this->http->lastJson());

        $this->client->transaction()->updateReleaseDate('PAY-1', null);
        $this->assertSame('{"release_date":null}', $this->http->last()['body'], 'null must be sent to release the hold');
    }

    public function testMarketplacePayments()
    {
        $marketplace = $this->client->marketplace();

        $marketplace->payments(['seller_identifier' => 'MER-1', 'status' => 'captured', 'order_by[field]' => 'created_at', 'order_by[direction]' => 'asc'], 1, 25);
        $this->assertSame('GET', $this->http->last()['method']);
        $this->assertSame(
            '/marketplace/payments?page=1&per_page=25&seller_identifier=MER-1&status=captured&order_by[field]=created_at&order_by[direction]=asc',
            $this->http->lastPath()
        );

        $marketplace->payments();
        $this->assertSame('/marketplace/payments', $this->http->lastPath());

        $marketplace->getPayment('PAY-9');
        $this->assertSame('/marketplace/payments/PAY-9', $this->http->lastPath());

        $marketplace->refundPayment('PAY-9', 12.5);
        $this->assertSame('POST', $this->http->last()['method']);
        $this->assertSame('/marketplace/payments/PAY-9/refunds', $this->http->lastPath());
        $this->assertSame(['amount' => 12.5], $this->http->lastJson());
    }

    public function testApplePayCertificateSigningRequestSendsEmptyObject()
    {
        $this->client->wallet()->createApplePayCertificateSigningRequest();

        $this->assertSame('POST', $this->http->last()['method']);
        $this->assertSame('/apple_pay/certificate_signing_requests', $this->http->lastPath());
        $this->assertSame('{}', $this->http->last()['body']);
    }

    public function testUploadApplePayCertificate()
    {
        $this->client->wallet()->uploadApplePayCertificate('TFMwdExT');
        $this->assertSame('/apple_pay/certificates', $this->http->lastPath());
        $this->assertSame(['content' => 'TFMwdExT'], $this->http->lastJson());
    }

    public function testUploadApplePayCertificateFileConvertsDerToBase64Pem()
    {
        $der = random_bytes(200);
        $path = tempnam(sys_get_temp_dir(), 'mamo-cer-');
        file_put_contents($path, $der);
        try {
            $this->client->wallet()->uploadApplePayCertificateFile($path);
        } finally {
            unlink($path);
        }

        $pem = base64_decode($this->http->lastJson()['content'], true);
        $this->assertStringStartsWith("-----BEGIN CERTIFICATE-----\n", $pem);
        $this->assertStringEndsWith("-----END CERTIFICATE-----\n", $pem);
        foreach (explode("\n", trim($pem)) as $line) {
            $this->assertLessThanOrEqual(64, strlen($line), 'PEM lines are wrapped at 64 characters');
        }
        $body = str_replace(["-----BEGIN CERTIFICATE-----", "-----END CERTIFICATE-----", "\n"], '', $pem);
        $this->assertSame($der, base64_decode($body, true));
    }

    public function testUploadApplePayCertificateFileKeepsPem()
    {
        $pem = "-----BEGIN CERTIFICATE-----\nTUlJQ2Zha2U=\n-----END CERTIFICATE-----\n";
        $path = tempnam(sys_get_temp_dir(), 'mamo-pem-');
        file_put_contents($path, $pem);
        try {
            $this->client->wallet()->uploadApplePayCertificateFile($path);
        } finally {
            unlink($path);
        }

        $this->assertSame($pem, base64_decode($this->http->lastJson()['content'], true));
    }

    public function testUploadApplePayCertificateFileRejectsMissingFile()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->client->wallet()->uploadApplePayCertificateFile('/nonexistent/apple_pay.cer');
    }

    public function testTransactionInfoHasPayoutSharesAndSeller()
    {
        $info = (new \MamoPay\Api\Objects\TransactionInfo())->set([
            'payout_shares' => [(object) ['recipient_id' => 'REP-1', 'release_date' => '2026-12-31']],
            'seller' => (object) ['identifier' => 'MER-1', 'business_name' => 'Acme'],
        ]);

        $this->assertSame('REP-1', $info->payout_shares[0]->recipient_id);
        $this->assertSame('MER-1', $info->seller->identifier);
        $this->assertNull((new \MamoPay\Api\Objects\TransactionInfo())->seller);
    }

    private function header(array $request, string $name): ?string
    {
        foreach ($request['headers'] as $header) {
            $parts = explode(':', $header, 2);
            if (count($parts) === 2 && strcasecmp(trim($parts[0]), $name) === 0) {
                return trim($parts[1]);
            }
        }

        return null;
    }
}
