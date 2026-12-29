<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Resources;

use Ufriends\Sdk\UfriendsClient;

final class WebhooksResource
{
    public function __construct(private readonly UfriendsClient $client) {}

    /** @return array<string, mixed> */
    public function configure(string $webhookUrl): array
    {
        return $this->client->request('POST', '/webhook/configure', ['webhookUrl' => $webhookUrl]);
    }

    /** @return array<string, mixed> */
    public function getConfig(): array
    {
        return $this->client->request('GET', '/webhook/config');
    }

    /** @return array<string, mixed> */
    public function test(): array
    {
        return $this->client->request('POST', '/webhook/test', []);
    }

    /** @return array<string, mixed> */
    public function regenerateSecret(): array
    {
        return $this->client->request('POST', '/webhook/regenerate-secret', []);
    }

    /** @return array<string, mixed> */
    public function logs(int $limit = 20): array
    {
        return $this->client->request('GET', '/webhook/logs', null, ['limit' => $limit]);
    }
}
