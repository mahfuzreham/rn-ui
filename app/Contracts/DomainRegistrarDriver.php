<?php

declare(strict_types=1);

namespace App\Contracts;

interface DomainRegistrarDriver
{
    public function checkAvailability(string $domain, array $options = []): array;
    public function registerDomain(array $order): array;
    public function transferDomain(array $order): array;
    public function renewDomain(string $remoteId, int $years = 1): array;
    public function updateNameservers(string $remoteId, array $nameservers): array;
}