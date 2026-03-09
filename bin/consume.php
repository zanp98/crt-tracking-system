<?php

declare(strict_types=1);

use App\Config;
use PhpAmqpLib\Connection\AMQPStreamConnection;

require_once __DIR__ . '/../vendor/autoload.php';

$config = new Config();

$options = getopt('', ['account-id::', 'aggregate-seconds::']);
$filterAccountId = isset($options['account-id']) ? (string) $options['account-id'] : null;
$aggregateSeconds = isset($options['aggregate-seconds']) ? max(1, (int) $options['aggregate-seconds']) : null;

$reconnectDelaySeconds = 5;
$maxReconnectDelaySeconds = 15;

echo "consumer starting; filter=" . ($filterAccountId ?? 'none') . ", aggregate=" . ($aggregateSeconds ?? 0) . PHP_EOL;

while (true) {
    $counts = [];
    $windowStart = time();

    try {
        $connection = new AMQPStreamConnection(
            $config->rabbitHost(),
            $config->rabbitPort(),
            $config->rabbitUser(),
            $config->rabbitPassword()
        );
        $channel = $connection->channel();
        $channel->exchange_declare($config->rabbitExchange(), 'topic', false, true, false);
        [$queueName] = $channel->queue_declare('', false, false, true, true);
        $channel->queue_bind($queueName, $config->rabbitExchange(), 'tracking.*');

        echo 'connected to RabbitMQ' . PHP_EOL;
        $reconnectDelaySeconds = 5;

        $channel->basic_consume(
            $queueName,
            '',
            false,
            true,
            false,
            false,
            function ($message) use (&$counts, $filterAccountId, $aggregateSeconds): void {
                $payload = json_decode($message->getBody(), true);
                if (!is_array($payload)) {
                    return;
                }

                $accountId = (string) ($payload['accountId'] ?? '');
                if ($accountId === '') {
                    return;
                }

                if ($filterAccountId !== null && $filterAccountId !== '' && $filterAccountId !== $accountId) {
                    return;
                }

                if ($aggregateSeconds === null) {
                    echo json_encode($payload, JSON_UNESCAPED_SLASHES) . PHP_EOL;
                    return;
                }

                $counts[$accountId] = ($counts[$accountId] ?? 0) + 1;
            }
        );

        while ($channel->is_consuming()) {
            $channel->wait(null, false, 1);
            if ($aggregateSeconds !== null && time() - $windowStart >= $aggregateSeconds) {
                $summary = [
                    'windowSeconds' => $aggregateSeconds,
                    'totalEvents' => array_sum($counts),
                    'perAccount' => $counts,
                ];
                echo json_encode($summary, JSON_UNESCAPED_SLASHES) . PHP_EOL;
                $counts = [];
                $windowStart = time();
            }
        }

        $channel->close();
        $connection->close();
    } catch (Throwable $exception) {
        fwrite(STDERR, sprintf(
            "[%s] consumer connection lost: %s; reconnecting in %ds\n",
            date(DATE_ATOM),
            $exception->getMessage(),
            $reconnectDelaySeconds
        ));
        sleep($reconnectDelaySeconds);
        $reconnectDelaySeconds = min($maxReconnectDelaySeconds, $reconnectDelaySeconds * 2);
    }
}
