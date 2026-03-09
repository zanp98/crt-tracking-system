<?php

declare(strict_types=1);

use App\Config;
use App\Database\ConnectionFactory;
use App\Messaging\RabbitPublisher;
use App\Repository\AccountRepository;
use App\Repository\EventRepository;
use App\Service\TrackingService;

require_once __DIR__ . '/../vendor/autoload.php';

$config = new Config();
$pdo = ConnectionFactory::create($config);

return [
    'config' => $config,
    'pdo' => $pdo,
    'tracking_service' => new TrackingService(
        new AccountRepository($pdo),
        new EventRepository($pdo),
        new RabbitPublisher($config),
    ),
];
