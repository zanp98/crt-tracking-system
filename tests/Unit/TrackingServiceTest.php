<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contract\AccountRepositoryInterface;
use App\Contract\EventPublisherInterface;
use App\Contract\EventRepositoryInterface;
use App\Domain\TrackingEvent;
use App\Service\TrackingService;
use PHPUnit\Framework\TestCase;

final class TrackingServiceTest extends TestCase
{
    public function testPublishesAndPersistsEventForActiveAccount(): void
    {
        $accountRepo = new class implements AccountRepositoryInterface {
            public function isActive(string $accountId): bool
            {
                return $accountId === 'acc-100';
            }
        };

        $eventRepo = new class implements EventRepositoryInterface {
            public ?TrackingEvent $savedEvent = null;

            public function save(TrackingEvent $event): void
            {
                $this->savedEvent = $event;
            }
        };

        $publisher = new class implements EventPublisherInterface {
            public ?TrackingEvent $publishedEvent = null;

            public function publish(TrackingEvent $event): void
            {
                $this->publishedEvent = $event;
            }
        };

        $service = new TrackingService($accountRepo, $eventRepo, $publisher);
        $result = $service->track('acc-100', 'payload');

        self::assertTrue($result->accepted);
        self::assertSame(202, $result->statusCode);
        self::assertInstanceOf(TrackingEvent::class, $eventRepo->savedEvent);
        self::assertInstanceOf(TrackingEvent::class, $publisher->publishedEvent);
        self::assertSame('acc-100', $eventRepo->savedEvent->accountId);
        self::assertSame('payload', $eventRepo->savedEvent->data);
    }

    public function testRejectsInactiveAccount(): void
    {
        $accountRepo = new class implements AccountRepositoryInterface {
            public function isActive(string $accountId): bool
            {
                return false;
            }
        };

        $eventRepo = new class implements EventRepositoryInterface {
            public function save(TrackingEvent $event): void
            {
                throw new \RuntimeException('save should not be called');
            }
        };

        $publisher = new class implements EventPublisherInterface {
            public function publish(TrackingEvent $event): void
            {
                throw new \RuntimeException('publish should not be called');
            }
        };

        $service = new TrackingService($accountRepo, $eventRepo, $publisher);
        $result = $service->track('acc-999', 'payload');

        self::assertFalse($result->accepted);
        self::assertSame(403, $result->statusCode);
    }
}
