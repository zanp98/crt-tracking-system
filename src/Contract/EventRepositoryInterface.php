<?php

declare(strict_types=1);

namespace App\Contract;

use App\Domain\TrackingEvent;

interface EventRepositoryInterface
{
    public function save(TrackingEvent $event): void;
}
