<?php

declare(strict_types=1);

namespace App\Service;

final class TrackingResult
{
    private function __construct(
        public readonly bool $accepted,
        public readonly int $statusCode,
        public readonly string $message,
    ) {
    }

    public static function accepted(): self
    {
        return new self(true, 202, 'event accepted');
    }

    public static function inactiveAccount(): self
    {
        return new self(false, 403, 'account missing or inactive');
    }

    public static function invalidData(): self
    {
        return new self(false, 400, 'data is required');
    }
}
