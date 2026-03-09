<?php

declare(strict_types=1);

namespace App\Contract;

use App\Domain\TrackingEvent;

interface EventPublisherInterface
{
    public function publish(TrackingEvent $event): void;
}
