<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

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

    public function test_valid_whmcs_credentials_create_a_portal_session(): void
    {
        config([
            'whmcs.base_url' => 'https://my.resellnom.com',
            'whmcs.api_url' => 'https://my.resellnom.com/includes/api.php',
            'whmcs.identifier' => 'test-id',
            'whmcs.secret' => 'test-secret',
        ]);

        Http::fakeSequence()
            ->push(['data' => ['email' => 'client@example.com', 'firstname' => 'Test', 'lastname' => 'Client', 'clients' => [['uuid' => 'test-client-uuid', 'selected' => true]]]], 200)
            ->push(['result' => 'success', 'client' => ['userid' => 246]], 200);

        $this->post('/login', ['email' => 'client@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('whmcs_client_id', 246);
    }
}
