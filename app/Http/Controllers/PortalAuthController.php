<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WHMCS\WHMCSClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

final class PortalAuthController
{
    public function __construct(private readonly WHMCSClient $whmcs) {}

    public function showLogin(): View|RedirectResponse
    {
        if (session()->has('whmcs_client_id')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'max:64'],
        ]);

        try {
            $response = $this->authRequest('POST', '/user/session', $credentials);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['email' => 'Unable to connect to the account service. Please try again.'])->onlyInput('email');
        }

        if ($response->status() === 202) {
            $apiState = (string) $response->header('X-Api-State', '');
            if ($apiState === '') {
                return back()->withErrors(['email' => 'WHMCS did not return a valid two-factor challenge.'])->onlyInput('email');
            }

            $request->session()->put('whmcs_pending_api_state', $apiState);
            $request->session()->put('whmcs_pending_email', $credentials['email']);
            $request->session()->put('whmcs_pending_at', time());
            return redirect()->route('login.2fa');
        }

        if (!$response->successful()) {
            return back()->withErrors(['email' => 'The email address or password is incorrect.'])->onlyInput('email');
        }

        return $this->completeLogin($request, $response->json('data', []), (string) $response->header('X-Api-State', ''));
    }

    public function showTwoFactor(Request $request): View|RedirectResponse
    {
        if (!$this->hasFreshChallenge($request)) {
            $this->clearChallenge($request);
            return redirect()->route('login')->withErrors(['email' => 'Your login challenge expired. Please sign in again.']);
        }

        return view('auth.two-factor');
    }

    public function verifyTwoFactor(Request $request): RedirectResponse
    {
        if (!$this->hasFreshChallenge($request)) {
            $this->clearChallenge($request);
            return redirect()->route('login')->withErrors(['email' => 'Your login challenge expired. Please sign in again.']);
        }

        $data = $request->validate(['key' => ['required', 'string', 'max:32']]);
        $state = (string) $request->session()->get('whmcs_pending_api_state');

        try {
            $response = $this->authRequest('POST', '/user/session/verify', ['fields' => ['key' => $data['key']]], $state);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['key' => 'Unable to verify your code. Please try again.']);
        }

        if (!$response->successful()) {
            return back()->withErrors(['key' => 'The verification code is invalid or expired.']);
        }

        $knownClientId = (int) $request->session()->get('whmcs_pending_client_id', 0);
        $this->clearChallenge($request);
        return $this->completeLogin($request, $response->json('data', []), (string) $response->header('X-Api-State', $state), $knownClientId);
    }

    public function showRegister(): View|RedirectResponse
    {
        if (session()->has('whmcs_client_id')) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phonenumber' => ['required', 'string', 'max:32'],
            'address1' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'postcode' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'size:2'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
            'terms' => ['accepted'],
        ]);

        try {
            $created = $this->whmcs->call('AddClient', [
                'firstname' => $data['firstname'],
                'lastname' => $data['lastname'],
                'email' => $data['email'],
                'phonenumber' => $data['phonenumber'],
                'address1' => $data['address1'],
                'city' => $data['city'],
                'state' => $data['state'],
                'postcode' => $data['postcode'],
                'country' => strtoupper($data['country']),
                'password2' => $data['password'],
                'clientip' => $request->ip(),
                'noemail' => false,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['email' => 'We could not create this account. The email may already be registered or required WHMCS fields may be missing.'])->withInput($request->except(['password', 'password_confirmation']));
        }

        $clientId = (int) ($created['clientid'] ?? 0);
        if ($clientId < 1) {
            return back()->withErrors(['email' => 'WHMCS did not return a valid customer account. Please contact support.'])->withInput($request->except(['password', 'password_confirmation']));
        }

        // AddClient creates the WHMCS user and client record; authenticate through WHMCS REST API.
        try {
            $response = $this->authRequest('POST', '/user/session', ['email' => $data['email'], 'password' => $data['password']]);
            if ($response->status() === 202) {
                $state = (string) $response->header('X-Api-State', '');
                if ($state !== '') {
                    $request->session()->put('whmcs_pending_api_state', $state);
                    $request->session()->put('whmcs_pending_email', $data['email']);
                    $request->session()->put('whmcs_pending_at', time());
                    $request->session()->put('whmcs_pending_client_id', $clientId);
                    return redirect()->route('login.2fa');
                }
            }
            if ($response->successful()) {
                return $this->completeLogin($request, $response->json('data', []), (string) $response->header('X-Api-State', ''), $clientId);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->route('login')->with('status', 'Your ResellNom account was created. Please sign in with your new credentials.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function forgotPassword(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:255']]);

        try {
            $this->whmcs->call('ResetPassword', ['email' => $data['email']]);
        } catch (Throwable $exception) {
            // Do not reveal whether an email address exists in WHMCS.
            report($exception);
        }

        return redirect()->route('password.request')->with('status', 'If an account exists for that email, WHMCS will send password reset instructions.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $state = (string) $request->session()->get('whmcs_api_state', '');
        if ($state !== '') {
            try {
                $this->authRequest('DELETE', '/user/session', [], $state);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function completeLogin(Request $request, array $user, string $apiState, int $knownClientId = 0): RedirectResponse
    {
        $clients = $user['clients'] ?? [];
        if (isset($clients['uuid'])) {
            $clients = [$clients];
        }
        $clients = is_array($clients) ? array_values(array_filter($clients, 'is_array')) : [];

        $selected = array_values(array_filter($clients, static fn (array $client): bool => (bool) ($client['selected'] ?? false)));
        if ($knownClientId > 0) {
            $clientId = $knownClientId;
        } elseif (count($selected) === 1 && count($clients) === 1) {
            $clientId = $this->resolveClientId((string) ($user['email'] ?? ''));
        } elseif (count($clients) === 1) {
            $clientId = $this->resolveClientId((string) ($user['email'] ?? ''));
        } else {
            return redirect()->route('login')->withErrors(['email' => 'This login is linked to multiple or no client accounts. Please contact support to link the correct account.']);
        }

        if ($clientId < 1) {
            return redirect()->route('login')->withErrors(['email' => 'We could not match your WHMCS customer profile. Please contact support.']);
        }

        $request->session()->regenerate();
        $request->session()->put('whmcs_client_id', $clientId);
        $request->session()->put('whmcs_authenticated_at', time());
        if ($apiState !== '') {
            $request->session()->put('whmcs_api_state', $apiState);
        }

        return redirect()->intended(route('dashboard'));
    }

    private function resolveClientId(string $email): int
    {
        if ($email === '') {
            return 0;
        }

        $data = $this->whmcs->call('GetClientsDetails', ['email' => $email]);
        return (int) ($data['client']['id'] ?? $data['clientid'] ?? 0);
    }

    private function authRequest(string $method, string $path, array $payload = [], string $apiState = '')
    {
        $base = rtrim((string) config('whmcs.base_url'), '/');
        $request = Http::acceptJson()
            ->asJson()
            ->connectTimeout(8)
            ->timeout((int) config('whmcs.timeout', 20))
            ->withOptions(['verify' => (bool) config('whmcs.verify_ssl', true)]);

        if ($apiState !== '') {
            $request = $request->withHeaders(['X-Api-State' => $apiState]);
        }

        return $request->send($method, $base . '/api/v2' . $path, ['json' => $payload]);
    }

    private function hasFreshChallenge(Request $request): bool
    {
        return $request->session()->has('whmcs_pending_api_state')
            && (time() - (int) $request->session()->get('whmcs_pending_at', 0)) <= 300;
    }

    private function clearChallenge(Request $request): void
    {
        $request->session()->forget(['whmcs_pending_api_state', 'whmcs_pending_email', 'whmcs_pending_at', 'whmcs_pending_client_id']);
    }
}
