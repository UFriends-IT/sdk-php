<?php

declare(strict_types=1);

namespace Ufriends\Sdk;

use InvalidArgumentException;

final class Webhook
{
    /**
     * Validate X-Ufriends-Signature using constant-time HMAC-SHA256.
     */
    public static function verifySignature(string $rawBody, ?string $signature, ?string $webhookSecret): bool
    {
        if ($rawBody === '' || !$signature || !$webhookSecret) {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);
        return hash_equals($expected, trim($signature));
    }

    /**
     * Verify signature and decode the JSON webhook payload.
     *
     * @return array<string, mixed>
     */
    public static function verifyAndParse(string $rawBody, ?string $signature, ?string $webhookSecret): array
    {
        if (!self::verifySignature($rawBody, $signature, $webhookSecret)) {
            throw new InvalidArgumentException('Invalid Ufriends webhook signature.');
        }
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException('Invalid JSON webhook payload.');
        }
        return $decoded;
    }
}
