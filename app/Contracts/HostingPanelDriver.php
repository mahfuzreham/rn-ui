<?php

declare(strict_types=1);

namespace App\Contracts;

interface HostingPanelDriver
{
    public function createAccount(array $service, array $credentials = []): array;
    public function suspendAccount(string $remoteId, string $reason = ''): array;
    public function unsuspendAccount(string $remoteId): array;
    public function terminateAccount(string $remoteId): array;
    public function changePackage(string $remoteId, string $package): array;
    public function getAccountStatus(string $remoteId): array;
}