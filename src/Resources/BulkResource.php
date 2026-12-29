<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Resources;

use CURLStringFile;
use Ufriends\Sdk\UfriendsClient;

final class BulkResource
{
    public function __construct(private readonly UfriendsClient $client) {}

    /** @param array<int, array<string, mixed>> $items @return array<string, mixed> */
    public function createJob(array $items): array
    {
        return $this->client->request('POST', '/bulk/jobs', ['items' => $items]);
    }

    /** @return array<string, mixed> */
    public function createJobFromCsv(string $csvContent, string $filename = 'batch.csv'): array
    {
        $file = new CURLStringFile($csvContent, $filename, 'text/csv');
        return $this->client->request('POST', '/bulk/jobs', null, null, ['file' => $file]);
    }

    /** @return array<string, mixed> */
    public function getJobStatus(int|string $jobId): array
    {
        return $this->client->request('GET', '/bulk/jobs/' . rawurlencode((string) $jobId));
    }

    public function downloadResults(int|string $jobId): string
    {
        return (string) $this->client->request('GET', '/bulk/jobs/' . rawurlencode((string) $jobId) . '/download', null, null, null, true, 'text');
    }
}
