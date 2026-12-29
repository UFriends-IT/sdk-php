<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Resources;

use CURLFile;
use CURLStringFile;
use Ufriends\Sdk\UfriendsClient;

final class ManualServicesResource
{
    public function __construct(private readonly UfriendsClient $client) {}

    /** @return array<string, mixed> */
    public function pricing(): array
    {
        return $this->client->request('GET', '/manual-services/pricing');
    }

    /** @return array<string, mixed> */
    public function uploadId(string $filePathOrBytes, string $filename = 'document.jpg', string $mimeType = 'application/octet-stream', bool $isRawBytes = false): array
    {
        $file = $isRawBytes
            ? new CURLStringFile($filePathOrBytes, $filename, $mimeType)
            : new CURLFile($filePathOrBytes, $mimeType, $filename);
        return $this->client->request('POST', '/manual-services/upload-id', null, null, ['file' => $file]);
    }

    /** @param array<string, mixed> $params @return array<string, mixed> */
    public function submit(array $params): array
    {
        return $this->client->request('POST', '/manual-services/submit', $this->client->ensureIdempotencyKey($params), null, null, true, 'json', true);
    }

    /** @param array<string, mixed> $query @return array<string, mixed> */
    public function history(array $query = []): array
    {
        return $this->client->request('GET', '/manual-services/history', null, $query);
    }

    /** @return array<string, mixed> */
    public function get(int|string $id): array
    {
        return $this->client->request('GET', '/manual-services/' . rawurlencode((string) $id));
    }

    /** @return array<string, mixed> */
    public function getProof(int|string $id): array
    {
        return $this->client->request('GET', '/manual-services/' . rawurlencode((string) $id) . '/proof');
    }
}
