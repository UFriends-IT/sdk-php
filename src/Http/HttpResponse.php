<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Http;

final class HttpResponse
{
    /**
     * @param array<string, string> $headers Lowercase header keys
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly string $body,
        public readonly array $headers = [],
    ) {}

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }
}
