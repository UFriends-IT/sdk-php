<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Resources;

use Ufriends\Sdk\UfriendsClient;

final class WalletResource
{
    public function __construct(private readonly UfriendsClient $client) {}

    /** @return array<string, mixed> */
    public function balance(): array
    {
        return $this->client->request('GET', '/wallet/balance');
    }

    /** @param array<string, mixed> $query @return array<string, mixed> */
    public function transactions(array $query = []): array
    {
        return $this->client->request('GET', '/wallet/transactions', null, $query);
    }

    /** @return array<string, mixed> */
    public function getTransaction(string $reference): array
    {
        return $this->client->request('GET', '/wallet/transactions/' . rawurlencode($reference));
    }

    /** @return array<string, mixed> */
    public function listVirtualAccounts(): array
    {
        return $this->client->request('GET', '/wallet/virtual-accounts');
    }

    /** @return array<string, mixed> */
    public function createVirtualAccount(string $provider = 'PAYMENTPOINT'): array
    {
        return $this->client->request('POST', '/wallet/virtual-accounts', ['provider' => $provider]);
    }
}
