<?php

namespace MamoPay\Api;

/**
 * Wallets: exchange an Apple Pay or Google Pay payment token from your own checkout for a
 * single-use token you can charge with Transaction::chargeApplePay() / chargeGooglePay().
 */
class Wallet
{
    private HttpClient $httpClient;

    public function __construct($httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * Create Apple Pay token
     * Exchanges the encrypted `paymentData` returned by the Apple Pay sheet for a single-use token.
     * Then charge it with Transaction::chargeApplePay($paymentLinkId, $token).
     *
     * @param array|object|string $token_data The raw Apple Pay `paymentData` object (an array, an object,
     *                                        or its JSON string)
     * @return object{
     *     type: string,
     *     token: string,
     *     expires_on: string,
     * }
     */
    public function applePayToken($token_data)
    {
        return $this->httpClient->sendRequest(
            '/apple_pay/tokens',
            ['token_data' => $this->normalizeTokenData($token_data)],
            HttpClient::METHOD_POST
        );
    }

    /**
     * Create Google Pay token
     * Exchanges the Google Pay `tokenizationData.token` for a single-use token.
     * Then charge it with Transaction::chargeGooglePay($paymentLinkId, $token).
     *
     * @param array|object|string $token_data The parsed Google Pay `tokenizationData.token` object. Google
     *                                        returns it as a JSON string; that string is accepted and decoded here.
     * @return object{
     *     type: string,
     *     token: string,
     *     expires_on: string,
     * }
     */
    public function googlePayToken($token_data)
    {
        return $this->httpClient->sendRequest(
            '/google_pay/tokens',
            ['token_data' => $this->normalizeTokenData($token_data)],
            HttpClient::METHOD_POST
        );
    }

    /**
     * The API expects token_data as a JSON object. Accept a JSON string too, decoding it to an object
     * (not an array) so empty objects stay `{}` when re-encoded.
     */
    private function normalizeTokenData($token_data)
    {
        if (is_string($token_data)) {
            $decoded = json_decode($token_data);
            if (! is_object($decoded)) {
                throw new \InvalidArgumentException('token_data must be a JSON object');
            }

            return $decoded;
        }

        return $token_data;
    }
}
