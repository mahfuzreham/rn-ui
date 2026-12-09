<?php

declare(strict_types=1);

namespace App\Contracts;

interface NotificationDriver
{
    public function send(string $recipient, string $subject, string $body, array $options = []): array;
}