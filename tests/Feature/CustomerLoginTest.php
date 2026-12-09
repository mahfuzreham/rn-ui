<?php

namespace Tests\\Feature;

use Tests\\TestCase;

class CustomerLoginTest extends TestCase
{
    public function test_custom_login_page_is_public(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in to ResellNom');
    }

    public function test_customer_dashboard_redirects_to_custom_login_without_session(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }
}
