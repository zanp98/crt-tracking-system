<?php

declare(strict_types=1);

namespace App\Repository;

use App\Contract\AccountRepositoryInterface;
use PDO;

final class AccountRepository implements AccountRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function isActive(string $accountId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT is_active FROM accounts WHERE account_id = :account_id LIMIT 1'
        );
        $stmt->execute(['account_id' => $accountId]);
        $row = $stmt->fetch();

        if ($row === false) {
            return false;
        }

        return (bool) $row['is_active'];
    }
}
