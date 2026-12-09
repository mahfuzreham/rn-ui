<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\DomainRegistrarDriver;
use App\Contracts\HostingPanelDriver;
use App\Contracts\PaymentGatewayDriver;
use PHPUnit\Framework\TestCase;

final class DriverContractTest extends TestCase
{
    public function test_provider_contracts_are_available(): void
    {
        self::assertTrue(interface_exists(PaymentGatewayDriver::class));
        self::assertTrue(interface_exists(HostingPanelDriver::class));
        self::assertTrue(interface_exists(DomainRegistrarDriver::class));
    }
}
