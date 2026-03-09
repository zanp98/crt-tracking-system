<?php

declare(strict_types=1);

namespace App\Service;

use App\Contract\AccountRepositoryInterface;
use App\Contract\EventPublisherInterface;
use App\Contract\EventRepositoryInterface;
use App\Domain\TrackingEvent;
use DateTimeImmutable;
use DateTimeZone;

final class TrackingService
{
    public function __construct(
        private readonly AccountRepositoryInterface $accountRepository,
        private readonly EventRepositoryInterface $eventRepository,
        private readonly EventPublisherInterface $publisher,
    ) {
    }

    public function track(string $accountId, ?string $data): TrackingResult
    {
        $trimmedData = $data === null ? '' : trim($data);
        if ($trimmedData === '') {
            return TrackingResult::invalidData();
        }

        if (!$this->accountRepository->isActive($accountId)) {
            return TrackingResult::inactiveAccount();
        }

        $event = new TrackingEvent(
            accountId: $accountId,
            timestamp: (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
            data: $trimmedData,
        );

        $this->eventRepository->save($event);
        $this->publisher->publish($event);

        return TrackingResult::accepted();
    }
}
