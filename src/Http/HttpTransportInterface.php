<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Http;

interface HttpTransportInterface
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|string|null $body
     */
    public function send(
        string $method,
        string $url,
        array $headers = [],
        array|string|null $body = null,
        int $timeoutSeconds = 30,
    ): HttpResponse;
}
