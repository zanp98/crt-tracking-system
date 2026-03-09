<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domain\TrackingEvent;
use App\Repository\AccountRepository;
use App\Repository\EventRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class PostgresIntegrationTest extends TestCase
{
    private ?PDO $pdo = null;

    protected function setUp(): void
    {
        $dsn = getenv('TEST_DATABASE_DSN');
        $user = getenv('TEST_DATABASE_USER');
        $pass = getenv('TEST_DATABASE_PASSWORD');

        if ($dsn === false || $user === false || $pass === false) {
            self::markTestSkipped('TEST_DATABASE_DSN/USER/PASSWORD env vars are required for integration tests.');
        }

        $this->pdo = new PDO((string) $dsn, (string) $user, (string) $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $this->pdo->exec('DROP TABLE IF EXISTS tracking_events');
        $this->pdo->exec('DROP TABLE IF EXISTS accounts');

        $this->pdo->exec('CREATE TABLE accounts (
            account_id VARCHAR(128) PRIMARY KEY,
            account_name VARCHAR(255) NOT NULL,
            is_active BOOLEAN NOT NULL DEFAULT TRUE
        )');
        $this->pdo->exec('CREATE TABLE tracking_events (
            id BIGSERIAL PRIMARY KEY,
            account_id VARCHAR(128) NOT NULL REFERENCES accounts(account_id),
            data TEXT NOT NULL,
            received_at TIMESTAMPTZ NOT NULL
        )');
    }

    public function testRepositoriesWorkWithRealPostgres(): void
    {
        self::assertInstanceOf(PDO::class, $this->pdo);

        $this->pdo->exec(
            "INSERT INTO accounts (account_id, account_name, is_active) VALUES
            ('acc-1', 'A', TRUE),
            ('acc-2', 'B', FALSE)"
        );

        $accountRepo = new AccountRepository($this->pdo);
        $eventRepo = new EventRepository($this->pdo);

        self::assertTrue($accountRepo->isActive('acc-1'));
        self::assertFalse($accountRepo->isActive('acc-2'));
        self::assertFalse($accountRepo->isActive('missing'));

        $eventRepo->save(new TrackingEvent('acc-1', gmdate(DATE_ATOM), 'payload'));
        self::assertSame(1, $eventRepo->countUniqueAccountIdsLastWeek());
    }
}
