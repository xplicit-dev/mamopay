<?php

namespace MamoPay\Api;

use MamoPay\Api\Objects\WebhookInfo;

/**
 * Webhook
 */
class Webhook
{
    private HttpClient $httpClient;

    private $endpoint = '/webhooks/';

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * Webhook registration for updates on one-off payment statuses and subscription payment statues
     *
     * Mamo first sends an unsigned test POST with body {"ping":"pong"} to $uri; it must answer 2xx or
     * registration fails with 422 "Webhook is unreachable".
     *
     * When a new webhook is created the response includes `signing_secret`, used to verify deliveries with
     * Webhook::verifySignature(). It is returned only once (never by list or update, nor when calling this
     * again with the URL of an existing webhook, which instead adds the events to it), so store it securely.
     *
     * @param string $uri
     * @param array $enabled_events See WebhookEvent constants
     * @param string $auth_header Optional secret Mamo sends as the Authorization header on every delivery
     * @return WebhookInfo
     */
    public function create(string $uri, array $enabled_events, string $auth_header = '')
    {

        $params = ['url' => $uri, 'enabled_events' => $enabled_events];
        if (!empty($auth_header)) {
            $params['auth_header'] = $auth_header;
        }
        return $this->httpClient->sendRequest($this->endpoint, $params, $this->httpClient::METHOD_POST);
    }

    /**
     * Fetches all registered webhooks for a given business
     *
     * @return array<WebhookInfo>
     */
    public function all()
    {
        return $this->httpClient->sendRequest($this->endpoint, [], $this->httpClient::METHOD_GET);
    }

    /**
     * To update webhook details
     * Every field is optional: pass null to leave the URL or the event list unchanged.
     * The event list sent here replaces the current one.
     *
     * @param string $webhookId
     * @param string|null $uri
     * @param array|null $enabled_events
     * @param string $auth_header
     * @return WebhookInfo
     */
    public function update(string $webhookId, ?string $uri = null, ?array $enabled_events = null, string $auth_header="")
    {
        $params = [];
        if ($uri !== null) {
            $params['url'] = $uri;
        }
        if ($enabled_events !== null) {
            $params['enabled_events'] = $enabled_events;
        }
        if (!empty($auth_header)) {
            $params['auth_header'] = $auth_header;
        }
        return $this->httpClient->sendRequest($this->endpoint . $webhookId, (object) $params, $this->httpClient::METHOD_PATCH);
    }

    /**
     * Verify the `Mamo-Signature` header of a webhook delivery: an HMAC-SHA256 of the raw request body,
     * keyed with the webhook's signing_secret and hex-encoded.
     *
     * Pass the body exactly as received (e.g. file_get_contents('php://input')), not re-encoded JSON.
     * Webhooks created before signing was introduced (2026-10-26) have no secret and send no signature;
     * re-create them to get one. The registration ping ({"ping":"pong"}) is never signed.
     *
     * @param string $rawBody The raw request body
     * @param string|null $signatureHeader Value of the Mamo-Signature header (e.g. $_SERVER['HTTP_MAMO_SIGNATURE'])
     * @param string $signingSecret The signing_secret returned when the webhook was created
     * @return bool
     */
    public static function verifySignature(string $rawBody, ?string $signatureHeader, string $signingSecret): bool
    {
        if ($signatureHeader === null || $signatureHeader === '' || $signingSecret === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $signingSecret), strtolower(trim($signatureHeader)));
    }

    /**
     * To delete a registered webhook
     *
     * @param string $webhookId
     *
     * @return bool
     */
    public function delete(string $webhookId)
    {
        $status = false;
        $response = $this->httpClient->sendRequest($this->endpoint . $webhookId, [], $this->httpClient::METHOD_DELETE);
        if (!empty($response->success) && $response->success == true) {
            $status = true;
        }
        return $status;
    }

    /**
     * To delete all registered webhooks
     * 
     */
    public function deleteAll()
    {
        $status = false;
        $registeredWebhooks = $this->all();
        try {
            foreach ($registeredWebhooks as $webhook) {
                $this->delete($webhook->id);
            }
            $status = true;
        } catch (\Throwable $th) {
        }
        return $status;
    }
}
