<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Exceptions;

use RuntimeException;

class UfriendsApiException extends RuntimeException
{
    public readonly int $statusCode;
    public readonly ?int $errorCode;
    public readonly ?int $retryAfter;
    public readonly ?string $requiredScope;
    public readonly ?float $dailyLimit;
    public readonly ?float $dailySpent;
    public readonly ?float $remaining;
    public readonly mixed $rawPayload;

    public function __construct(string $message, int $statusCode, mixed $payload = null)
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->rawPayload = $payload;
        $arr = is_array($payload) ? $payload : [];
        $this->errorCode = isset($arr['errorCode']) && is_numeric($arr['errorCode']) ? (int) $arr['errorCode'] : null;
        $this->retryAfter = isset($arr['retryAfter']) && is_numeric($arr['retryAfter']) ? (int) $arr['retryAfter'] : null;
        $this->requiredScope = isset($arr['requiredScope']) && is_string($arr['requiredScope']) ? $arr['requiredScope'] : null;
        $this->dailyLimit = isset($arr['dailyLimit']) && is_numeric($arr['dailyLimit']) ? (float) $arr['dailyLimit'] : null;
        $this->dailySpent = isset($arr['dailySpent']) && is_numeric($arr['dailySpent']) ? (float) $arr['dailySpent'] : null;
        $this->remaining = isset($arr['remaining']) && is_numeric($arr['remaining']) ? (float) $arr['remaining'] : null;
    }

    public function isRateLimit(): bool
    {
        return $this->statusCode === 429 || $this->errorCode === 4029;
    }

    public function isScopeError(): bool
    {
        return $this->errorCode === 4034;
    }

    public function isSpendLimitError(): bool
    {
        return $this->errorCode === 4035;
    }

    public function isSandboxRestriction(): bool
    {
        return $this->errorCode === 4033;
    }
}
