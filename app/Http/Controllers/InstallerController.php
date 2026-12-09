<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

final class InstallerController
{
    public function show(): View|RedirectResponse
    {
        if (is_file(storage_path('app/installed.lock'))) {
            return redirect()->route('dashboard');
        }

        return view('installer.index', ['checks' => $this->requirements()]);
    }

    public function install(Request $request): RedirectResponse
    {
        if (is_file(storage_path('app/installed.lock'))) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'installer_token' => ['required', 'string', 'max:128'],
            'app_url' => ['required', 'url', 'starts_with:https://'],
            'whmcs_base_url' => ['required', 'url', 'starts_with:https://'],
            'whmcs_identifier' => ['required', 'string', 'max:255'],
            'whmcs_secret' => ['required', 'string', 'max:255'],
            'whmcs_sso_secret' => ['required', 'string', 'min:48', 'max:255'],
        ]);

        $tokenPath = storage_path('app/installer.token');
        $storedHash = is_file($tokenPath) ? trim((string) file_get_contents($tokenPath)) : '';

        if ($storedHash === '' || !hash_equals($storedHash, hash('sha256', $validated['installer_token']))) {
            return back()->withErrors(['installer_token' => 'Invalid or expired installer token.']);
        }

        $host = strtolower((string) parse_url($validated['whmcs_base_url'], PHP_URL_HOST));
        $allowedHost = strtolower((string) config('whmcs.allowed_host', 'my.resellnom.com'));

        if ($host !== $allowedHost) {
            return back()->withErrors(['whmcs_base_url' => 'WHMCS host must be exactly '.$allowedHost.'.']);
        }

        $apiUrl = 'https://' . $allowedHost . '/includes/api.php';

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->connectTimeout(8)
                ->timeout(20)
                ->withOptions(['verify' => true])
                ->post($apiUrl, [
                    'identifier' => $validated['whmcs_identifier'],
                    'secret' => $validated['whmcs_secret'],
                    'action' => 'GetCurrencies',
                    'responsetype' => 'json',
                ]);

            $response->throw();
            $result = $response->json();

            if (!is_array($result) || ($result['result'] ?? null) !== 'success') {
                return back()->withErrors([
                    'whmcs_identifier' => 'WHMCS API test failed. Check credentials, API role permissions and Server B IP allowlist.',
                ])->withInput($request->except(['installer_token', 'whmcs_secret', 'whmcs_sso_secret']));
            }
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors([
                'whmcs_base_url' => 'Could not connect to WHMCS over verified HTTPS. Check SSL, DNS and outbound firewall.',
            ])->withInput($request->except(['installer_token', 'whmcs_secret', 'whmcs_sso_secret']));
        }

        $envPath = base_path('.env');
        if (!is_file($envPath) || !is_writable($envPath)) {
            return back()->withErrors([
                'installer_token' => 'The private .env file must exist and be writable. Copy .env.example to .env from Terminal first.',
            ]);
        }

        $values = [
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => $validated['app_url'],
            'WHMCS_BASE_URL' => 'https://' . $allowedHost,
            'WHMCS_API_URL' => $apiUrl,
            'WHMCS_IDENTIFIER' => $validated['whmcs_identifier'],
            'WHMCS_SECRET' => $validated['whmcs_secret'],
            'WHMCS_SSO_SECRET' => $validated['whmcs_sso_secret'],
            'WHMCS_VERIFY_SSL' => 'true',
            'WHMCS_ALLOWED_HOST' => $allowedHost,
            'WHMCS_SSO_ENABLED' => 'true',
        ];

        $contents = (string) file_get_contents($envPath);
        foreach ($values as $key => $value) {
            $line = $key . '="' . str_replace(["\\", '"', "\n", "\r"], ["\\\\", '\\"', '\\n', ''], $value) . '"';
            $pattern = '/^' . preg_quote($key, '/') . '=.*/m';
            if (preg_match($pattern, $contents)) {
                $contents = preg_replace($pattern, $line, $contents, 1) ?? $contents;
            } else {
                $contents .= PHP_EOL . $line;
            }
        }

        $temporary = $envPath . '.install-tmp';
        if (file_put_contents($temporary, $contents, LOCK_EX) === false || !rename($temporary, $envPath)) {
            @unlink($temporary);
            return back()->withErrors(['installer_token' => 'Unable to save .env configuration.']);
        }

        @chmod($envPath, 0600);

        $lockDirectory = storage_path('app');
        if (!is_dir($lockDirectory) && !mkdir($lockDirectory, 0700, true) && !is_dir($lockDirectory)) {
            return back()->withErrors(['installer_token' => 'Unable to create private installation lock directory.']);
        }

        file_put_contents(storage_path('app/installed.lock'), now()->toIso8601String(), LOCK_EX);
        @chmod(storage_path('app/installed.lock'), 0600);
        @unlink($tokenPath);

        return redirect()->route('dashboard')->with('status', 'Portal configuration saved. Refresh Laravel configuration cache from Terminal.');
    }


    public function checkWhmcsPermissions(Request $request): \\Illuminate\\Http\\JsonResponse
    {
        if (is_file(storage_path('app/installed.lock'))) {
            return response()->json(['message' => 'Portal is already installed.'], 409);
        }

        $validated = $request->validate([
            'whmcs_base_url' => ['required', 'url', 'starts_with:https://'],
            'whmcs_identifier' => ['required', 'string', 'max:255'],
            'whmcs_secret' => ['required', 'string', 'max:255'],
        ]);

        $host = strtolower((string) parse_url($validated['whmcs_base_url'], PHP_URL_HOST));
        $allowedHost = strtolower((string) config('whmcs.allowed_host', 'my.resellnom.com'));
        if ($host !== $allowedHost) {
            return response()->json(['message' => 'WHMCS host must be exactly '.$allowedHost.'.'], 422);
        }

        $apiUrl = 'https://' . $allowedHost . '/includes/api.php';
        $tests = [
            'GetCurrencies' => 'Required for installer connection validation and currency display.',
            'GetProducts' => 'Required for the portal product catalogue and order page.',
            'GetPaymentMethods' => 'Required to show available payment methods during order placement.',
        ];
        $results = [];

        foreach ($tests as $action => $purpose) {
            try {
                $response = Http::asForm()->acceptJson()->connectTimeout(8)->timeout(20)
                    ->withOptions(['verify' => true])
                    ->post($apiUrl, [
                        'identifier' => $validated['whmcs_identifier'],
                        'secret' => $validated['whmcs_secret'],
                        'action' => $action,
                        'responsetype' => 'json',
                    ]);
                $data = $response->json();
                $success = $response->successful() && is_array($data) && ($data['result'] ?? null) === 'success';
                $results[] = [
                    'permission' => $action,
                    'status' => $success ? 'pass' : 'fail',
                    'purpose' => $purpose,
                    'message' => $success ? 'Permission/API action passed.' : (string) ($data['message'] ?? $data['message'] ?? 'API action failed; check role permission, credential and IP allowlist.'),
                ];
            } catch (Throwable $exception) {
                report($exception);
                $results[] = [
                    'permission' => $action,
                    'status' => 'error',
                    'purpose' => $purpose,
                    'message' => 'Connection or verified HTTPS request failed.',
                ];
            }
        }

        return response()->json([
            'results' => $results,
            'note' => 'Client-specific actions (GetClientsDetails, GetClientsProducts, GetClientsDomains, GetInvoices, GetTickets, GetTicket, GetInvoice) and write actions (AddOrder, OpenTicket, AddTicketReply) cannot be safely tested here without a real test client and/or creating data. Grant them only if those portal features are enabled, then test with a WHMCS staging client.',
        ]);
    }

    private function requirements(): array
    {
        return [
            'PHP 8.3 or newer' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'cURL extension' => extension_loaded('curl'),
            'OpenSSL extension' => extension_loaded('openssl'),
            'Mbstring extension' => extension_loaded('mbstring'),
            'JSON extension' => extension_loaded('json'),
            'Storage writable' => is_writable(storage_path('app')),
            'Bootstrap cache writable' => is_writable(base_path('bootstrap/cache')),
            'Private .env writable' => is_file(base_path('.env')) && is_writable(base_path('.env')),
        ];
    }
}
