<?php

declare(strict_types=1);

namespace App\Domain;

final class TrackingEvent
{
    public function __construct(
        public readonly string $accountId,
        public readonly string $timestamp,
        public readonly string $data,
    ) {
    }

    public function toArray(): array
    {
        return [
            'accountId' => $this->accountId,
            'timestamp' => $this->timestamp,
            'data' => $this->data,
        ];
    }

    public static function fromArray(array $payload): self
    {
        return new self(
            (string) ($payload['accountId'] ?? ''),
            (string) ($payload['timestamp'] ?? ''),
            (string) ($payload['data'] ?? ''),
        );
    }
}
