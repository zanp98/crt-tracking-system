<?php

declare(strict_types=1);

namespace App\Repository;

use App\Contract\EventRepositoryInterface;
use App\Domain\TrackingEvent;
use PDO;

final class EventRepository implements EventRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function save(TrackingEvent $event): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tracking_events (account_id, data, received_at)
             VALUES (:account_id, :data, :received_at)'
        );
        $stmt->execute([
            'account_id' => $event->accountId,
            'data' => $event->data,
            'received_at' => $event->timestamp,
        ]);
    }

    public function countUniqueAccountIdsLastWeek(): int
    {
        $stmt = $this->pdo->query(
            "SELECT COUNT(DISTINCT account_id) AS cnt
             FROM tracking_events
             WHERE received_at >= NOW() - INTERVAL '7 days'"
        );
        $row = $stmt->fetch();

        return (int) ($row['cnt'] ?? 0);
    }
}
