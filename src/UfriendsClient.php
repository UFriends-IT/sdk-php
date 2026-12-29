<?php

declare(strict_types=1);

namespace Ufriends\Sdk;

use InvalidArgumentException;
use Ufriends\Sdk\Exceptions\UfriendsApiException;
use Ufriends\Sdk\Http\CurlTransport;
use Ufriends\Sdk\Http\HttpResponse;
use Ufriends\Sdk\Http\HttpTransportInterface;
use Ufriends\Sdk\Resources\BulkResource;
use Ufriends\Sdk\Resources\DiscoveryResource;
use Ufriends\Sdk\Resources\IdentityResource;
use Ufriends\Sdk\Resources\ManualServicesResource;
use Ufriends\Sdk\Resources\PinsResource;
use Ufriends\Sdk\Resources\ServicesResource;
use Ufriends\Sdk\Resources\WalletResource;
use Ufriends\Sdk\Resources\WebhooksResource;

class UfriendsClient
{
    public const DEFAULT_BASE_URL = 'https://www.ufriends.com.ng/api/v1';

    private string $apiKey;
    private string $baseUrl;
    private int $timeoutSeconds;
    private int $maxRetries;
    private int $retryBaseDelayMs;
    private HttpTransportInterface $transport;

    private DiscoveryResource $discovery;
    private ServicesResource $services;
    private IdentityResource $identity;
    private ManualServicesResource $manualServices;
    private PinsResource $pins;
    private WalletResource $wallet;
    private BulkResource $bulk;
    private WebhooksResource $webhooks;

    public function __construct(
        string $apiKey,
        string $baseUrl = self::DEFAULT_BASE_URL,
        int $timeoutSeconds = 30,
        int $maxRetries = 2,
        int $retryBaseDelayMs = 400,
        ?HttpTransportInterface $transport = null,
    ) {
        $trimmed = trim($apiKey);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Ufriends API key is required (sk_test_... or sk_live_...).');
        }
        $this->apiKey = $trimmed;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeoutSeconds = max(1, $timeoutSeconds);
        $this->maxRetries = max(0, $maxRetries);
        $this->retryBaseDelayMs = max(0, $retryBaseDelayMs);
        $this->transport = $transport ?? new CurlTransport();

        $this->discovery = new DiscoveryResource($this);
        $this->services = new ServicesResource($this);
        $this->identity = new IdentityResource($this);
        $this->manualServices = new ManualServicesResource($this);
        $this->pins = new PinsResource($this);
        $this->wallet = new WalletResource($this);
        $this->bulk = new BulkResource($this);
        $this->webhooks = new WebhooksResource($this);
    }

    public function isSandbox(): bool
    {
        return str_starts_with($this->apiKey, 'sk_test_');
    }

    public function discovery(): DiscoveryResource { return $this->discovery; }
    public function services(): ServicesResource { return $this->services; }
    public function identity(): IdentityResource { return $this->identity; }
    public function manualServices(): ManualServicesResource { return $this->manualServices; }
    public function pins(): PinsResource { return $this->pins; }
    public function wallet(): WalletResource { return $this->wallet; }
    public function bulk(): BulkResource { return $this->bulk; }
    public function webhooks(): WebhooksResource { return $this->webhooks; }

    public static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function ensureIdempotencyKey(array $params): array
    {
        if (empty($params['idempotencyKey'])) {
            $params['idempotencyKey'] = self::uuidV4();
        }
        return $params;
    }

    /**
     * @param array<string, mixed>|null $jsonBody
     * @param array<string, mixed>|null $query
     * @param array<string, mixed>|null $multipart
     */
    public function request(
        string $method,
        string $path,
        ?array $jsonBody = null,
        ?array $query = null,
        ?array $multipart = null,
        bool $auth = true,
        string $responseType = 'json',
        bool $idempotent = false,
    ): mixed {
        $upper = strtoupper($method);
        $cleanPath = $path === '' ? '' : (str_starts_with($path, '/') ? $path : '/' . $path);
        $url = $this->baseUrl . $cleanPath;

        if ($query !== null && count($query) > 0) {
            $filtered = array_filter($query, static fn ($v) => $v !== null && (string) $v !== '');
            if (count($filtered) > 0) {
                $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($filtered);
            }
        }

        $headers = ['User-Agent' => 'ufriends-php-sdk/1.0.0'];
        if ($auth) {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
        }
        if ($responseType === 'json') {
            $headers['Accept'] = 'application/json';
        }

        $body = null;
        if ($multipart !== null) {
            $body = $multipart;
        } elseif ($jsonBody !== null && in_array($upper, ['POST', 'PUT', 'PATCH'], true)) {
            $headers['Content-Type'] = 'application/json';
            $body = json_encode($jsonBody, JSON_THROW_ON_ERROR);
        }

        $canRetry = $upper === 'GET' || $idempotent;
        $attempts = $canRetry ? $this->maxRetries + 1 : 1;

        $response = null;
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $response = $this->transport->send($upper, $url, $headers, $body, $this->timeoutSeconds);
            if (in_array($response->statusCode, [429, 502, 503, 504], true) && $attempt < $attempts) {
                $retryAfter = $response->header('retry-after');
                $delayMs = ($retryAfter !== null && ctype_digit($retryAfter))
                    ? min(((int) $retryAfter) * 1000, 10000)
                    : (int) ($this->retryBaseDelayMs * (2 ** ($attempt - 1)));
                if ($delayMs > 0) {
                    usleep($delayMs * 1000);
                }
                continue;
            }
            break;
        }

        return $this->decodeResponse($response, $responseType);
    }

    private function decodeResponse(HttpResponse $response, string $responseType): mixed
    {
        if ($response->statusCode >= 400) {
            $decoded = json_decode($response->body, true);
            $payload = is_array($decoded) ? $decoded : ['message' => $response->body !== '' ? $response->body : "HTTP {$response->statusCode}"];
            $msg = (string) ($payload['message'] ?? $payload['error'] ?? "Ufriends API error (HTTP {$response->statusCode})");
            throw new UfriendsApiException($msg, $response->statusCode, $payload);
        }

        if ($responseType === 'binary') {
            return [
                'data' => $response->body,
                'contentType' => $response->header('content-type') ?? 'application/octet-stream',
                'contentDisposition' => $response->header('content-disposition'),
            ];
        }

        if ($responseType === 'text') {
            return $response->body;
        }

        $decoded = json_decode($response->body, true);
        if (!is_array($decoded)) {
            throw new UfriendsApiException('Invalid JSON response from Ufriends API', $response->statusCode, $response->body);
        }
        return $decoded;
    }
}
