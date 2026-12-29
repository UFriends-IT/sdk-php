<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Resources;

use Ufriends\Sdk\UfriendsClient;

final class ServicesResource
{
    public function __construct(private readonly UfriendsClient $client) {}

    /** @return array<string, mixed> */
    public function list(string $type): array
    {
        return $this->client->request('GET', '/services/' . rawurlencode($type));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function verify(array $params): array
    {
        return $this->client->request('POST', '/services/verify', $params);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function purchase(array $params): array
    {
        $payload = $this->client->ensureIdempotencyKey($params);
        return $this->client->request('POST', '/services/purchase', $payload, null, null, true, 'json', true);
    }
}
