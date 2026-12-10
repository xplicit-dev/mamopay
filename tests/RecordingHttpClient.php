<?php

namespace MamoPay\Api\Tests;

use MamoPay\Api\HttpClient;

/**
 * HttpClient test double: records each outgoing request instead of calling the API, and answers
 * with a queued (or default 200 "{}") response.
 */
class RecordingHttpClient extends HttpClient
{
    /** @var array<int, array{method: string, url: string, headers: array, body: string|null}> */
    public array $requests = [];

    /** @var array<int, array{http_code: int, body: string|false, error: string}> */
    public array $responses = [];

    public function __construct()
    {
        parent::__construct('test-key', false);
        $this->sleepTimeOnRateLimitHitInSeconds = 0;
    }

    public function queueResponse(int $httpCode, $body, string $error = ''): self
    {
        $this->responses[] = ['http_code' => $httpCode, 'body' => $body, 'error' => $error];

        return $this;
    }

    protected function performRequest(string $method, string $url, array $headers, ?string $body): array
    {
        // Mirror the base headers the real client adds
        $headers = array_merge(['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'], $headers);
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

        return array_shift($this->responses) ?? ['http_code' => 200, 'body' => '{}', 'error' => ''];
    }

    public function last(): array
    {
        return end($this->requests);
    }

    /** Path and query relative to the API root, e.g. "/links/?page=2" */
    public function lastPath(): string
    {
        return substr($this->last()['url'], strlen('https://business.mamopay.com/manage_api/v1'));
    }

    public function lastJson()
    {
        return json_decode($this->last()['body'], true);
    }

    public function lastHeader(string $name): ?string
    {
        foreach ($this->last()['headers'] as $header) {
            [$key, $value] = array_map('trim', explode(':', $header, 2)) + [1 => null];
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }
}
