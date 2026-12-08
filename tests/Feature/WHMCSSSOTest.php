<?php

namespace Tests\Feature;

use Tests\TestCase;

class WHMCSSSOTest extends TestCase
{
    public function test_valid_sso_signature_creates_whmcs_client_session_once(): void
    {
        $secret = str_repeat('s', 64);
        config([
            'whmcs.sso_enabled' => true,
            'whmcs.sso_secret' => $secret,
        ]);

        $clientId = 246;
        $timestamp = time();
        $nonce = str_repeat('a', 32);
        $payload = $clientId . '|' . $timestamp . '|' . $nonce;
        $signature = hash_hmac('sha256', $payload, $secret);

        $query = compact('clientId', 'timestamp', 'nonce', 'signature');
        $query['client_id'] = $query['clientId'];
        unset($query['clientId']);

        $this->get('/sso/consume?' . http_build_query($query))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('whmcs_client_id', $clientId);

        $this->get('/sso/consume?' . http_build_query($query))
            ->assertForbidden();
    }

    public function test_invalid_sso_signature_is_rejected(): void
    {
        config([
            'whmcs.sso_enabled' => true,
            'whmcs.sso_secret' => str_repeat('s', 64),
        ]);

        $this->get('/sso/consume?' . http_build_query([
            'client_id' => 246,
            'timestamp' => time(),
            'nonce' => str_repeat('b', 32),
            'signature' => str_repeat('0', 64),
        ]))->assertForbidden();
    }

    public function test_expired_sso_link_is_rejected(): void
    {
        $secret = str_repeat('s', 64);
        config([
            'whmcs.sso_enabled' => true,
            'whmcs.sso_secret' => $secret,
        ]);

        $clientId = 246;
        $timestamp = time() - 120;
        $nonce = str_repeat('c', 32);
        $signature = hash_hmac('sha256', $clientId . '|' . $timestamp . '|' . $nonce, $secret);

        $this->get('/sso/consume?' . http_build_query([
            'client_id' => $clientId,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'signature' => $signature,
        ]))->assertForbidden();
    }
}
