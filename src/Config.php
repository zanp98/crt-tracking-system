<?php

declare(strict_types=1);

namespace App;

final class Config
{
    public function databaseDsn(): string
    {
        return $this->required('DATABASE_DSN', 'pgsql:host=db;port=5432;dbname=tracking');
    }

    public function databaseUser(): string
    {
        return $this->required('DATABASE_USER', 'tracking');
    }

    public function databasePassword(): string
    {
        return $this->required('DATABASE_PASSWORD', 'tracking');
    }

    public function rabbitHost(): string
    {
        return $this->required('RABBITMQ_HOST', 'rabbitmq');
    }

    public function rabbitPort(): int
    {
        return (int) $this->required('RABBITMQ_PORT', '5672');
    }

    public function rabbitUser(): string
    {
        return $this->required('RABBITMQ_USER', 'guest');
    }

    public function rabbitPassword(): string
    {
        return $this->required('RABBITMQ_PASSWORD', 'guest');
    }

    public function rabbitExchange(): string
    {
        return $this->required('RABBITMQ_EXCHANGE', 'tracking.events');
    }

    private function required(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return $value;
    }
}
