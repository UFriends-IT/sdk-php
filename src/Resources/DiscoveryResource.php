<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Resources;

use Ufriends\Sdk\UfriendsClient;

final class DiscoveryResource
{
    public function __construct(private readonly UfriendsClient $client) {}

    /** @return array<string, mixed> */
    public function info(): array
    {
        return $this->client->request('GET', '', null, null, null, false);
    }
}
