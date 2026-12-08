<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class SSOController
{
    public function consume(Request $request): RedirectResponse
    {
        abort_unless((bool) config('whmcs.sso_enabled'), 404);

        $clientId = filter_var($request->query('client_id'), FILTER_VALIDATE_INT);
        $timestamp = filter_var($request->query('timestamp'), FILTER_VALIDATE_INT);
        $nonce = (string) $request->query('nonce', '');
        $signature = (string) $request->query('signature', '');
        $sharedSecret = (string) config('whmcs.sso_secret', '');

        if (!$clientId || $clientId < 1 || !$timestamp || $nonce === '' ||
            !preg_match('/^[a-f0-9]{32}$/', $nonce) ||
            !preg_match('/^[a-f0-9]{64}$/', $signature) ||
            strlen($sharedSecret) < 48 ||
            abs(time() - $timestamp) > 60) {
            abort(403, 'Invalid or expired SSO request.');
        }

        $payload = $clientId . '|' . $timestamp . '|' . $nonce;
        $expected = hash_hmac('sha256', $payload, $sharedSecret);

        if (!hash_equals($expected, $signature)) {
            abort(403, 'SSO signature verification failed.');
        }

        // Cache::add is atomic for the configured cache store; it prevents replay.
        if (!Cache::add('whmcs_sso_nonce:' . $nonce, true, now()->addMinutes(2))) {
            abort(403, 'This SSO link has already been used.');
        }

        $request->session()->regenerate();
        $request->session()->put('whmcs_client_id', (int) $clientId);
        $request->session()->put('whmcs_authenticated_at', time());

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away(rtrim((string) config('whmcs.base_url'), '/') . '/clientarea.php?action=logout');
    }
}
