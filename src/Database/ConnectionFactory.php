<?php

declare(strict_types=1);

namespace App\Database;

use App\Config;
use PDO;

final class ConnectionFactory
{
    public static function create(Config $config): PDO
    {
        $pdo = new PDO(
            $config->databaseDsn(),
            $config->databaseUser(),
            $config->databasePassword(),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        return $pdo;
    }
}
