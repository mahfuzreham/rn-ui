<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class PlatformSmokeTest extends TestCase
{
    public function test_home_redirects_to_customer_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('customer.login'));
    }

    public function test_customer_login_page_is_available(): void
    {
        $response = $this->get('/client/login');
        $response->assertOk();
        $response->assertSee('ResellNom Customer Login');
    }
}
