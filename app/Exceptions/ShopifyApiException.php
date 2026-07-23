<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ShopifyApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 500,
        public readonly array $errors = [],
        public readonly bool $retryable = false,
    ) {
        parent::__construct($message);
    }

    public function isRetryable(): bool
    {
        return $this->retryable;
    }
}