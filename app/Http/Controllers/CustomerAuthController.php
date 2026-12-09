<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

final class CustomerAuthController
{
    public function show(Request $request): View|RedirectResponse
    {
        if ((int) $request->session()->get('whmcs_client_id', 0) > 0) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', ['twoFactor' => $request->session()->has('whmcs_login_api_state')]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:4', 'max:64'],
        ]);

        try {
            $response = Http::asJson()->acceptJson()->connectTimeout(8)->timeout(20)
                ->withOptions(['verify' => (bool) config('whmcs.verify_ssl', true)])
                ->post($this->apiBase().'/user/session', [
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);

            if ($response->status() === 202) {
                $state = (string) $response->header('X-Api-State', '');
                if ($state === '') {
                    return back()->withErrors(['login' => 'WHMCS requested a second factor but did not return an API session state.']);
                }
                $request->session()->put('whmcs_login_api_state', $state);
                $request->session()->put('whmcs_login_email', $data['email']);
                return redirect()->route('login')->with('two_factor_required', true);
            }

            if (!$response->successful()) {
                return back()->withErrors(['login' => 'Login failed. Check your email and password, then try again.']);
            }

            return $this->completeLogin($request, $response->json(), (string) $response->header('X-Api-State', ''));
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['login' => 'Unable to connect securely to the WHMCS authentication service. Please try again.']);
        }
    }

    public function verifyTwoFactor(Request $request): RedirectResponse
    {
        $data = $request->validate(['key' => ['required', 'string', 'min:4', 'max:128']]);
        $state = (string) $request->session()->get('whmcs_login_api_state', '');

        if ($state === '') {
            return redirect()->route('login')->withErrors(['login' => 'Your verification session expired. Please sign in again.']);
        }

        try {
            $response = Http::asJson()->acceptJson()->withHeaders(['X-Api-State' => $state])
                ->connectTimeout(8)->timeout(20)
                ->withOptions(['verify' => (bool) config('whmcs.verify_ssl', true)])
                ->post($this->apiBase().'/user/session/verify', ['fields' => ['key' => $data['key']]]);

            if (!$response->successful()) {
                return back()->withErrors(['key' => 'The verification code was not accepted. Please try again.']);
            }

            return $this->completeLogin($request, $response->json(), (string) $response->header('X-Api-State', $state));
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['key' => 'Unable to verify with WHMCS. Please try again.']);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function completeLogin(Request $request, mixed $payload, string $apiState = ''): RedirectResponse
    {
        $user = is_array($payload) ? ($payload['data'] ?? null) : null;
        $email = is_array($user) ? (string) ($user['email'] ?? '') : '';
        $associatedClients = is_array($user) && is_array($user['clients'] ?? null) ? $user['clients'] : [];

        // Until the portal has a client-account picker, fail closed for users with zero or multiple linked WHMCS clients.
        if (count($associatedClients) !== 1) {
            return redirect()->route('login')->withErrors(['login' => 'This WHMCS user must have exactly one linked client account for portal login. Contact support if you manage multiple client accounts.']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('login')->withErrors(['login' => 'WHMCS did not return a verified customer identity.']);
        }

        // Resolve the numeric WHMCS client ID server-side only after WHMCS has authenticated the credentials.
        $lookup = Http::asForm()->acceptJson()->connectTimeout(8)->timeout(20)
            ->withOptions(['verify' => (bool) config('whmcs.verify_ssl', true)])
            ->post((string) config('whmcs.api_url'), [
                'identifier' => config('whmcs.identifier'),
                'secret' => config('whmcs.secret'),
                'action' => 'GetClientsDetails',
                'email' => $email,
                'stats' => 'false',
                'responsetype' => 'json',
            ]);

        $result = $lookup->json();
        $clientId = is_array($result) && ($result['result'] ?? null) === 'success'
            ? (int) ($result['client']['userid'] ?? $result['client']['clientid'] ?? $result['client']['id'] ?? $result['userid'] ?? 0)
            : 0;

        if (!$lookup->successful() || $clientId < 1) {
            return redirect()->route('login')->withErrors(['login' => 'Your WHMCS user is authenticated, but a matching billing client could not be resolved. Contact support.']);
        }

        if ($apiState !== '') {
            try {
                Http::withHeaders(['X-Api-State' => $apiState])->connectTimeout(5)->timeout(8)
                    ->withOptions(['verify' => (bool) config('whmcs.verify_ssl', true)])
                    ->delete($this->apiBase().'/user/session');
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $request->session()->forget(['whmcs_login_api_state', 'whmcs_login_email']);
        $request->session()->regenerate();
        $request->session()->put('whmcs_client_id', $clientId);
        $request->session()->put('whmcs_authenticated_at', time());

        return redirect()->intended(route('dashboard'));
    }

    private function apiBase(): string
    {
        $base = rtrim((string) config('whmcs.base_url'), '/');
        $host = strtolower((string) parse_url($base, PHP_URL_HOST));
        abort_unless($host === 'my.resellnom.com' && str_starts_with($base, 'https://'), 503);

        return $base.'/api/v2';
    }
}
