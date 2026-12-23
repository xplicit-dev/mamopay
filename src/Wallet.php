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
     * Create Apple Pay certificate signing request
     * First step of setting up the Apple Pay Payment Processing Certificate for native Apple Pay in an iOS app.
     * Save `content` as a .csr file and upload it to Apple (merchant identifier > Apple Pay Payment Processing
     * Certificate > Create Certificate); Apple returns apple_pay.cer for uploadApplePayCertificateFile().
     * A request expires after 24 hours and only the latest one can be used.
     *
     * @return object{
     *     identifier: string,
     *     content: string,
     *     expired_at: string,
     * }
     */
    public function createApplePayCertificateSigningRequest()
    {
        return $this->httpClient->sendRequest('/apple_pay/certificate_signing_requests', new \stdClass(), HttpClient::METHOD_POST);
    }

    /**
     * Upload Apple Pay certificate
     * Sends the certificate Apple issued for your latest signing request, already encoded as the API expects:
     * the certificate in PEM, then base64 (`openssl x509 -inform der -in apple_pay.cer | base64`).
     * To upload the apple_pay.cer file directly, use uploadApplePayCertificateFile().
     *
     * @param string $content base64 of the PEM certificate
     * @return object{id: string, public_key_hash: string, valid_from: string}
     */
    public function uploadApplePayCertificate(string $content)
    {
        return $this->httpClient->sendRequest('/apple_pay/certificates', ['content' => $content], HttpClient::METHOD_POST);
    }

    /**
     * Upload Apple Pay certificate from the apple_pay.cer file Apple issued (DER), or from a PEM file.
     * Does the PEM + base64 encoding the API expects, so no openssl step is needed.
     *
     * @param string $path Path to apple_pay.cer
     * @return object{id: string, public_key_hash: string, valid_from: string}
     */
    public function uploadApplePayCertificateFile(string $path)
    {
        $certificate = @file_get_contents($path);
        if ($certificate === false || $certificate === '') {
            throw new \InvalidArgumentException('Unable to read certificate file: ' . $path);
        }

        if (strpos($certificate, '-----BEGIN CERTIFICATE-----') !== false) {
            $pem = $certificate;
        } else {
            $pem = "-----BEGIN CERTIFICATE-----\n"
                . chunk_split(base64_encode($certificate), 64, "\n")
                . "-----END CERTIFICATE-----\n";
        }

        return $this->uploadApplePayCertificate(base64_encode($pem));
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
