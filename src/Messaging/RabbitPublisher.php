<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Config;
use App\Contract\EventPublisherInterface;
use App\Domain\TrackingEvent;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;

final class RabbitPublisher implements EventPublisherInterface
{
    private ?AMQPStreamConnection $connection = null;
    private ?AMQPChannel $channel = null;
    private bool $exchangeDeclared = false;

    public function __construct(private readonly Config $config)
    {
    }

    public function publish(TrackingEvent $event): void
    {
        $channel = $this->channel();

        $message = new AMQPMessage(
            json_encode($event->toArray(), JSON_THROW_ON_ERROR),
            [
                'content_type' => 'application/json',
                'delivery_mode' => 2,
            ]
        );

        try {
            $channel->basic_publish($message, $this->config->rabbitExchange(), 'tracking.ingested');
        } catch (\Throwable) {
            $this->resetConnection();
            $channel = $this->channel();
            $channel->basic_publish($message, $this->config->rabbitExchange(), 'tracking.ingested');
        }
    }

    public function __destruct()
    {
        $this->resetConnection();
    }

    private function channel(): AMQPChannel
    {
        if ($this->connection === null) {
            $this->connection = new AMQPStreamConnection(
                $this->config->rabbitHost(),
                $this->config->rabbitPort(),
                $this->config->rabbitUser(),
                $this->config->rabbitPassword()
            );
        }

        if ($this->channel === null || !$this->channel->is_open()) {
            $this->channel = $this->connection->channel();
        }

        if (!$this->exchangeDeclared) {
            $this->channel->exchange_declare($this->config->rabbitExchange(), 'topic', false, true, false);
            $this->exchangeDeclared = true;
        }

        return $this->channel;
    }

    private function resetConnection(): void
    {
        if ($this->channel !== null && $this->channel->is_open()) {
            $this->channel->close();
        }
        $this->channel = null;

        if ($this->connection !== null && $this->connection->isConnected()) {
            $this->connection->close();
        }
        $this->connection = null;
        $this->exchangeDeclared = false;
    }
}
