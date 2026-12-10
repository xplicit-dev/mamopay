<?php

namespace MamoPay\Api;


/**
 * HttpClient Class for interact with MamoPay API 
 * 
 */
class HttpClient
{
    public const METHOD_GET = 'GET';
    public const METHOD_POST = 'POST';
    public const METHOD_PUT = 'PUT';
    public const METHOD_DELETE = 'DELETE';
    public const METHOD_PATCH = 'PATCH';

    protected int $timeoutInSeconds = 60;
    protected bool $waitOnRateLimit = false;
    protected int $sleepTimeOnRateLimitHitInSeconds = 20;


    protected string $apiKey;

    protected string $protocol = 'https';
    protected string $apiHost;
    protected string $apiLocation = '/manage_api';
    protected string $apiVersion = 'v1';
    protected string $userAgent = 'mamopay API Client (mamopay.com)';

    protected string $liveApiHost = 'business.mamopay.com';
    protected string $stagingApiHost = 'sandbox.dev.business.mamopay.com';

    protected string $clientVersion = '1.0';

    public bool $debug = false;
    protected bool $skipSslVerification = false;

    protected array $rawResponseHeaders = [];

    /** @var string|null Idempotency-Key sent on write requests made through this client instance */
    protected ?string $idempotencyKey = null;

    /**
     * MamoPay HttpClient
     * @param string $apikey
     * @param bool $is_testing
     */
    public function __construct($apikey, $is_testing = false)
    {
        $this->apiKey = $apikey;
        $this->apiHost = ($is_testing ? $this->stagingApiHost : $this->liveApiHost);
    }

    /**
     * @throws RateLimitException
     *
     * @return mixed
     */
    public function sendRequest($endpoint, $params = [], $method = self::METHOD_GET, $filters = [], $headers = [])
    {
        $url = $this->getUrl($this->getEndpoint($endpoint, $filters));

        $requestHeaders = array_merge(['Content-Type: application/json'], $this->withIdempotencyHeader($method, $headers));

        $body = null;
        if ($this->methodHasBody($method)) {
            $body = $this->prepareData($params);
            $this->debug('Data: ' . $body);
        }

        $response = $this->performRequest($method, $url, $requestHeaders, $body);

        if ($response['http_code'] == 429) {
            return $this->handleRateLimitReached($endpoint, $params, $method, $filters, $headers);
        }

        return $this->buildResult($response);
    }

    /**
     * Send a multipart/form-data request, used for file uploads.
     *
     * Each entry in $fields is a scalar, a \CURLFile, or a list of those. A list is sent as repeated
     * `name[]` parts, e.g. ['files' => [$fileA, $fileB]] is sent as two `files[]` parts.
     *
     * @param string $endpoint
     * @param array $fields
     * @param string $method
     * @param array $headers Extra raw header lines
     * @return mixed
     */
    public function sendMultipartRequest($endpoint, array $fields, $method = self::METHOD_POST, $headers = [])
    {
        $url = $this->getUrl($this->getEndpoint($endpoint, []));

        $boundary = '----MamoPayPhp' . bin2hex(random_bytes(12));
        $body = $this->buildMultipartBody($fields, $boundary);
        $this->debug('Multipart fields: ' . implode(', ', array_keys($fields)));

        $requestHeaders = array_merge(
            ['Content-Type: multipart/form-data; boundary=' . $boundary],
            $this->withIdempotencyHeader($method, $headers)
        );

        $response = $this->performRequest($method, $url, $requestHeaders, $body);

        if ($response['http_code'] == 429) {
            $this->debug('Rate limit hit, sleeping and trying again');
            sleep($this->sleepTimeOnRateLimitHitInSeconds);

            return $this->sendMultipartRequest($endpoint, $fields, $method, $headers);
        }

        return $this->buildResult($response);
    }

    /**
     * Build a multipart/form-data body. Built by hand (rather than passing an array to cURL) so that
     * a list can be sent as repeated `name[]` parts, which a PHP array key cannot express.
     */
    protected function buildMultipartBody(array $fields, string $boundary): string
    {
        $parts = [];
        foreach ($fields as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $item) {
                    $parts[] = [$name . '[]', $item];
                }
            } else {
                $parts[] = [$name, $value];
            }
        }

        $body = '';
        foreach ($parts as [$name, $value]) {
            $body .= '--' . $boundary . "\r\n";
            if ($value instanceof \CURLFile) {
                $path = $value->getFilename();
                $contents = @file_get_contents($path);
                if ($contents === false) {
                    throw new \InvalidArgumentException('Unable to read file: ' . $path);
                }
                $fileName = $value->getPostFilename() !== '' ? $value->getPostFilename() : basename($path);
                $mimeType = $value->getMimeType() !== '' ? $value->getMimeType() : 'application/octet-stream';
                $body .= 'Content-Disposition: form-data; name="' . $name . '"; filename="' . str_replace('"', '', $fileName) . "\"\r\n";
                $body .= 'Content-Type: ' . $mimeType . "\r\n\r\n";
                $body .= $contents . "\r\n";
            } else {
                $body .= 'Content-Disposition: form-data; name="' . $name . "\"\r\n\r\n";
                $body .= (is_bool($value) ? ($value ? 'true' : 'false') : (string) $value) . "\r\n";
            }
        }
        $body .= '--' . $boundary . "--\r\n";

        return $body;
    }

    /**
     * Return a copy of this client that sends the given Idempotency-Key header on write requests
     * (POST, PUT, PATCH, DELETE). GET requests never carry it. The original client is unchanged.
     *
     * A key can be used once per endpoint, so use the returned client for a single write request
     * (or retries of that same request).
     *
     * @param string $idempotencyKey
     * @return static
     */
    public function withIdempotencyKey(string $idempotencyKey)
    {
        $client = clone $this;
        $client->idempotencyKey = $idempotencyKey;

        return $client;
    }

    /**
     * The Idempotency-Key this client sends on write requests, if any.
     */
    public function getIdempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }

    /**
     * Execute the HTTP call. Returns the HTTP status code, the raw body (false when cURL failed)
     * and the cURL error message.
     *
     * @param string $method
     * @param string $url
     * @param array $headers Raw header lines; Authorization and Accept are added here
     * @param string|null $body Encoded request body (JSON or multipart), or null for no body
     * @return array{http_code: int, body: string|false, error: string}
     */
    protected function performRequest(string $method, string $url, array $headers, ?string $body): array
    {
        $this->debug('URL: ' . $url);

        $curlSession = curl_init();

        curl_setopt($curlSession, CURLOPT_HEADER, false);
        curl_setopt($curlSession, CURLOPT_RETURNTRANSFER, true);

        curl_setopt($curlSession, CURLOPT_URL, $url);
        curl_setopt($curlSession, CURLOPT_TIMEOUT, $this->timeoutInSeconds);

        curl_setopt($curlSession, CURLOPT_HTTPHEADER, array_merge(['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'], $headers));
        curl_setopt($curlSession, CURLOPT_HEADERFUNCTION, function ($curl, $header) {
            $this->rawResponseHeaders[] = $header;

            return strlen($header);
        });

        if ($this->methodHasBody($method)) {
            curl_setopt($curlSession, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($curlSession, CURLOPT_POSTFIELDS, $body);
        }
        $this->setSslVerification($curlSession);

        $apiResult = curl_exec($curlSession);
        $headerInfo = curl_getinfo($curlSession);
        $error = curl_error($curlSession);
        curl_close($curlSession);

        $this->debug('Raw result: ' . $apiResult);
        $this->resetRawHeaders();

        return ['http_code' => (int) $headerInfo['http_code'], 'body' => $apiResult, 'error' => $error];
    }

    /**
     * Turn a raw response into the value returned to callers: the decoded JSON (or raw body)
     * on success, or an error object with error / errorcode / errormessage.
     */
    protected function buildResult(array $response)
    {
        $result = new \stdClass();
        $result->status = false;

        // CURL failed
        if ($response['body'] === false) {
            $result->error = true;
            $result->errorcode = 0;
            $result->errormessage = $response['error'];

            return $result;
        }

        // API returns error
        if (! in_array($response['http_code'], [200, 201, 204])) {
            $result->error = true;
            $result->errorcode = $response['http_code'];
            $result->errormessage = json_decode($response['body']);

            return $result;
        }

        // API returns success
        $apiResultJson = json_decode($response['body']);

        return (($apiResultJson === null) ? $response['body'] : $apiResultJson);
    }

    protected function methodHasBody($method): bool
    {
        return in_array($method, [self::METHOD_POST, self::METHOD_PUT, self::METHOD_DELETE, self::METHOD_PATCH]);
    }

    /**
     * Add the client's Idempotency-Key to a write request, unless the caller already set one.
     */
    protected function withIdempotencyHeader($method, array $headers): array
    {
        if ($this->idempotencyKey === null || ! $this->methodHasBody($method)) {
            return $headers;
        }
        foreach ($headers as $header) {
            if (stripos($header, 'Idempotency-Key:') === 0) {
                return $headers;
            }
        }
        $headers[] = 'Idempotency-Key: ' . $this->idempotencyKey;

        return $headers;
    }

    /**
     * Enable debug mode gives verbose output on requests and responses
     */
    public function enableDebugmode(): void
    {
        $this->debug = true;
    }

    /**
     * Disable Curl's SSL verification for testing
     */
    public function disableSslVerification(): void
    {
        $this->skipSslVerification = true;
    }

    public function setApihost(string $apiHost): void
    {
        $this->apiHost = $apiHost;
    }

    /**
     * @param string $protocol http or https
     */
    public function setProtocol(string $protocol): void
    {
        $this->protocol = $protocol;
    }

    public function setUseragent(string $userAgent): void
    {
        $this->userAgent = $userAgent;
    }

    /**
     * Change the timeout for CURL requests
     */
    public function setTimeoutInSeconds(int $timeoutInSeconds): void
    {
        $this->timeoutInSeconds = $timeoutInSeconds;
    }

    public function enableRetryOnRateLimitHit(): void
    {
        $this->waitOnRateLimit = true;
    }

    protected function getUrl(string $endpoint): string
    {
        return $this->protocol . '://' . $this->apiHost . $this->apiLocation . '/' . $this->apiVersion . $endpoint;
    }

    protected function prepareData($params)
    {
        return json_encode($params);
    }

    protected function getEndpoint(string $endpoint, ?array $filters): string
    {
        if (! empty($filters)) {
            $filters = array_filter($filters, function ($value) {
                return $value !== null;
            });
            $pairs = [];
            foreach ($filters as $key => $value) {
                // A list is sent as repeated `key[]=value` pairs, e.g. statuses[]=active&statuses[]=frozen
                if (is_array($value)) {
                    foreach ($value as $item) {
                        $pairs[] = $key . '[]=' . urlencode($item);
                    }
                } else {
                    $pairs[] = $key . '=' . urlencode($value);
                }
            }
            if (! empty($pairs)) {
                $endpoint .= '?' . implode('&', $pairs);
            }
        }

        return $endpoint;
    }

    protected function debug($message): void
    {
        if ($this->debug) {
            echo 'Debug: ' . $message . PHP_EOL;
        }
    }

    protected function parseRawHeaders(): array
    {
        $parsedHeaders = [];

        foreach ($this->rawResponseHeaders as $header) {
            $headerPieces = explode(':', $header, 2);

            if (! isset($headerPieces[0]) || ! isset($headerPieces[1])) {
                continue;
            }

            $parsedHeaders[strtolower($headerPieces[0])] = trim($headerPieces[1]);
        }

        return $parsedHeaders;
    }

    protected function resetRawHeaders(): void
    {
        $this->rawResponseHeaders = [];
    }

    protected function getRemainingRateLimit(array $apiResultHeaders)
    {
        return (array_key_exists('x-ratelimit-remaining', $apiResultHeaders)) ? $apiResultHeaders['x-ratelimit-remaining'] : null;
    }

    protected function setSslVerification($curlSession): void
    {
        if ($this->skipSslVerification) {
            curl_setopt($curlSession, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curlSession, CURLOPT_SSL_VERIFYHOST, false);
        }
    }

    /**
     * @throws RateLimitException
     */
    protected function handleRateLimitReached($endpoint, $params = [], $method = self::METHOD_GET, $filters = [], $headers = [])
    {
        if (! $this->waitOnRateLimit) {
            // throw new RateLimitException('Rate limit exceeded. Try again later.');
        }

        $this->debug('Rate limit hit, sleeping and trying again');

        sleep($this->sleepTimeOnRateLimitHitInSeconds);

        return $this->sendRequest($endpoint, $params, $method, $filters, $headers);
    }
}
