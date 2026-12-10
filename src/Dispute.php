<?php

namespace MamoPay\Api;

/**
 * Disputes (chargebacks) raised against your payments.
 * Each dispute is the payment object plus dispute_status, dispute_reason, dispute_amount,
 * dispute_currency, dispute_date and deadline_to_respond.
 */
class Dispute
{
    private HttpClient $httpClient;

    private $endpoint = '/disputes';

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * List disputes
     *
     * @param int|null $page Defaults to 1
     * @param int|null $per_page Defaults to 20
     * @return object{
     *     data: array<object>,
     *     pagination_meta: object,
     * }
     */
    public function all(?int $page = null, ?int $per_page = null)
    {
        return $this->httpClient->sendRequest($this->endpoint, [], HttpClient::METHOD_GET, ['page' => $page, 'per_page' => $per_page]);
    }

    /**
     * Fetch dispute
     *
     * @param string $paymentId Payment identifier of the disputed payment
     * @return object
     */
    public function get(string $paymentId)
    {
        return $this->httpClient->sendRequest($this->endpoint . '/' . $paymentId);
    }
}
