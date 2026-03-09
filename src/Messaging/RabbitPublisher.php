<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Config;
use App\Contract\EventPublisherInterface;
use App\Domain\TrackingEvent;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

final class RabbitPublisher implements EventPublisherInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function publish(TrackingEvent $event): void
    {
        $connection = new AMQPStreamConnection(
            $this->config->rabbitHost(),
            $this->config->rabbitPort(),
            $this->config->rabbitUser(),
            $this->config->rabbitPassword()
        );
        $channel = $connection->channel();
        $channel->exchange_declare($this->config->rabbitExchange(), 'topic', false, true, false);

        $message = new AMQPMessage(
            json_encode($event->toArray(), JSON_THROW_ON_ERROR),
            [
                'content_type' => 'application/json',
                'delivery_mode' => 2,
            ]
        );

        $channel->basic_publish($message, $this->config->rabbitExchange(), 'tracking.ingested');

        $channel->close();
        $connection->close();
    }
}
