<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Resources;

use Ufriends\Sdk\UfriendsClient;

final class PinsResource
{
    public function __construct(private readonly UfriendsClient $client) {}

    /** @return array<string, mixed> */
    public function available(int|string $serviceId): array
    {
        return $this->client->request('GET', '/pins/available/' . rawurlencode((string) $serviceId));
    }

    /** @param array<string, mixed> $params @return array<string, mixed> */
    public function purchase(array $params): array
    {
        return $this->client->request('POST', '/pins/purchase', $this->client->ensureIdempotencyKey($params), null, null, true, 'json', true);
    }

    /** @param array<string, mixed> $params @return array<string, mixed> */
    public function purchaseRechargeCards(array $params): array
    {
        return $this->client->request('POST', '/pins/recharge-cards/purchase', $this->client->ensureIdempotencyKey($params), null, null, true, 'json', true);
    }
}
