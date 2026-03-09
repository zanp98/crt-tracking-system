<?php

declare(strict_types=1);

use App\Repository\EventRepository;

$container = require __DIR__ . '/../src/bootstrap.php';
$repository = new EventRepository($container['pdo']);

echo $repository->countUniqueAccountIdsLastWeek() . PHP_EOL;
