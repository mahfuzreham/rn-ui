<?php

namespace Tests\Unit;

use Tests\TestCase;

class WHMCSConfigTest extends TestCase
{
    public function test_whmcs_backend_defaults_to_my_resellnom(): void
    {
        $this->assertSame(
            'https://my.resellnom.com',
            config('whmcs.base_url')
        );
    }

    public function test_whmcs_api_is_server_side_configuration(): void
    {
        $this->assertStringContainsString(
            '/includes/api.php',
            config('whmcs.api_url')
        );
    }
}
