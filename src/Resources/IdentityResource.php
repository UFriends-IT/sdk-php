<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Resources;

use Ufriends\Sdk\UfriendsClient;

final class IdentityResource
{
    public function __construct(private readonly UfriendsClient $client) {}

    /** @return array<string, mixed> */
    public function pricing(): array
    {
        return $this->client->request('GET', '/identity/pricing');
    }

    /** @param array<string, mixed> $params @return array<string, mixed> */
    public function verifyBvn(array $params): array
    {
        return $this->client->request('POST', '/identity/bvn', $this->client->ensureIdempotencyKey($params), null, null, true, 'json', true);
    }

    /** @param array<string, mixed> $params @return array<string, mixed> */
    public function verifyNin(array $params): array
    {
        return $this->client->request('POST', '/identity/nin', $this->client->ensureIdempotencyKey($params), null, null, true, 'json', true);
    }

    /** @param array<string, mixed> $query @return array<string, mixed> */
    public function listReports(string $type = 'nin', array $query = []): array
    {
        return $this->client->request('GET', '/identity/reports', null, array_merge(['type' => $type], $query));
    }

    /** @return array<string, mixed> */
    public function getReport(string $type, int|string $id): array
    {
        return $this->client->request('GET', '/identity/reports/' . rawurlencode($type) . '/' . rawurlencode((string) $id));
    }

    /** @return array{data: string, contentType: string, contentDisposition: ?string} */
    public function downloadSlip(string $type, int|string $reportId): array
    {
        return $this->client->request('GET', '/identity/slips/' . rawurlencode($type) . '/' . rawurlencode((string) $reportId) . '/download', null, null, null, true, 'binary');
    }

    /** @return array{data: string, contentType: string, contentDisposition: ?string} */
    public function downloadSlipByRef(string $reference): array
    {
        return $this->client->request('GET', '/identity/slips/by-ref/' . rawurlencode($reference) . '/download', null, null, null, true, 'binary');
    }
}
