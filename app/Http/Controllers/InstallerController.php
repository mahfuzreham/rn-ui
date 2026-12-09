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
            return redirect()->route('installer.complete');
        }

        return view('installer.index', ['checks' => $this->requirements()]);
    }

    public function complete(): View|RedirectResponse
    {
        if (!is_file(storage_path('app/installed.lock'))) {
            return redirect()->route('installer.show');
        }

        return view('installer.complete');
    }

    public function install(Request $request): RedirectResponse
    {
        if (is_file(storage_path('app/installed.lock'))) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'app_url' => ['required', 'url', 'starts_with:https://'],
            'whmcs_base_url' => ['required', 'url', 'starts_with:https://'],
            'whmcs_identifier' => ['required', 'string', 'max:255'],
            'whmcs_secret' => ['required', 'string', 'max:255'],
            'whmcs_sso_secret' => ['required', 'string', 'min:48', 'max:255'],
        ]);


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
                ->withOptions(['verify' => true, 'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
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
                ])->withInput($request->except(['whmcs_secret', 'whmcs_sso_secret']));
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
                'setup' => 'The private .env file must exist and be writable. Copy .env.example to .env from Terminal first.',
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
            return back()->withErrors(['setup' => 'Unable to save .env configuration.']);
        }

        @chmod($envPath, 0600);

        $lockDirectory = storage_path('app');
        if (!is_dir($lockDirectory) && !mkdir($lockDirectory, 0700, true) && !is_dir($lockDirectory)) {
            return back()->withErrors(['setup' => 'Unable to create private installation lock directory.']);
        }

        file_put_contents(storage_path('app/installed.lock'), now()->toIso8601String(), LOCK_EX);
        @chmod(storage_path('app/installed.lock'), 0600);

        return redirect()->route('installer.complete');
    }


    public function checkWhmcsPermissions(Request $request): \Illuminate\Http\JsonResponse
    {
        if (is_file(storage_path('app/installed.lock'))) {
            return response()->json(['message' => 'Portal is already installed.'], 409);
        }

        $validated = $request->validate([
            'whmcs_base_url' => ['required', 'url', 'starts_with:https://'],
            'whmcs_identifier' => ['required', 'string', 'max:255'],
            'whmcs_secret' => ['required', 'string', 'max:255'],
            'test_client_id' => ['nullable', 'integer', 'min:1'],
            'test_invoice_id' => ['nullable', 'integer', 'min:1'],
            'test_ticket_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $host = strtolower((string) parse_url($validated['whmcs_base_url'], PHP_URL_HOST));
        $allowedHost = strtolower((string) config('whmcs.allowed_host', 'my.resellnom.com'));
        if ($host !== $allowedHost) {
            return response()->json(['message' => 'WHMCS host must be exactly '.$allowedHost.'.'], 422);
        }

        $apiUrl = 'https://' . $allowedHost . '/includes/api.php';
        $tests = [
            ['action' => 'GetCurrencies', 'purpose' => 'Required for installer connection validation and currency display.', 'params' => [], 'group' => 'Core'],
            ['action' => 'GetProducts', 'purpose' => 'Required for the portal product catalogue and order page.', 'params' => [], 'group' => 'Core'],
            ['action' => 'GetPaymentMethods', 'purpose' => 'Required to show available payment methods during order placement.', 'params' => [], 'group' => 'Core'],
            ['action' => 'GetClientsDetails', 'purpose' => 'Read a sample client profile.', 'params' => isset($validated['test_client_id']) ? ['clientid' => (int) $validated['test_client_id']] : null, 'group' => 'Client read'],
            ['action' => 'GetClientsProducts', 'purpose' => 'Read products/services belonging to the sample client.', 'params' => isset($validated['test_client_id']) ? ['clientid' => (int) $validated['test_client_id']] : null, 'group' => 'Client read'],
            ['action' => 'GetClientsDomains', 'purpose' => 'Read domains belonging to the sample client.', 'params' => isset($validated['test_client_id']) ? ['clientid' => (int) $validated['test_client_id']] : null, 'group' => 'Client read'],
            ['action' => 'GetInvoices', 'purpose' => 'Read invoices belonging to the sample client.', 'params' => isset($validated['test_client_id']) ? ['userid' => (int) $validated['test_client_id']] : null, 'group' => 'Client read'],
            ['action' => 'GetInvoice', 'purpose' => 'Read the sample invoice.', 'params' => isset($validated['test_invoice_id']) ? ['invoiceid' => (int) $validated['test_invoice_id']] : null, 'group' => 'Client read'],
            ['action' => 'GetTickets', 'purpose' => 'Read support tickets belonging to the sample client.', 'params' => isset($validated['test_client_id']) ? ['clientid' => (int) $validated['test_client_id']] : null, 'group' => 'Client read'],
            ['action' => 'GetTicket', 'purpose' => 'Read the sample support ticket.', 'params' => isset($validated['test_ticket_id']) ? ['ticketid' => (int) $validated['test_ticket_id']] : null, 'group' => 'Client read'],
        ];

        $results = [];
        foreach ($tests as $test) {
            $action = $test['action'];
            if ($test['params'] === null) {
                $needed = match ($action) {
                    'GetInvoice' => 'Enter a sample Invoice ID to test this permission.',
                    'GetTicket' => 'Enter a sample Ticket ID to test this permission.',
                    default => 'Enter a sample Client ID to test this permission.',
                };
                $results[] = ['permission' => $action, 'status' => 'skipped', 'purpose' => $test['purpose'], 'message' => $needed, 'group' => $test['group']];
                continue;
            }

            try {
                $response = Http::asForm()->acceptJson()->connectTimeout(8)->timeout(20)
                    ->withOptions(['verify' => true, 'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                    ->post($apiUrl, array_merge([
                        'identifier' => $validated['whmcs_identifier'],
                        'secret' => $validated['whmcs_secret'],
                        'action' => $action,
                        'responsetype' => 'json',
                    ], $test['params']));
                $data = $response->json();
                $success = $response->successful() && is_array($data) && ($data['result'] ?? null) === 'success';
                $results[] = [
                    'permission' => $action,
                    'status' => $success ? 'pass' : 'fail',
                    'purpose' => $test['purpose'],
                    'message' => $success ? 'Permission and sample record test passed.' : (string) ($data['message'] ?? 'API action failed; check role permission, sample ID and IP allowlist.'),
                    'group' => $test['group'],
                ];
            } catch (Throwable $exception) {
                report($exception);
                $results[] = ['permission' => $action, 'status' => 'error', 'purpose' => $test['purpose'], 'message' => 'Connection or verified HTTPS request failed.', 'group' => $test['group']];
            }
        }

        foreach ([
            'AddOrder' => 'Creates a real order; not run automatically.',
            'OpenTicket' => 'Creates a real support ticket; not run automatically.',
            'AddTicketReply' => 'Posts a real reply to a ticket; not run automatically.',
        ] as $action => $reason) {
            $results[] = ['permission' => $action, 'status' => 'manual', 'purpose' => 'Write permission · staging test only.', 'message' => $reason . ' Enable the permission only if this feature is needed, then test manually with a staging client.', 'group' => 'Write'];
        }

        $counts = ['pass' => 0, 'fail' => 0, 'error' => 0, 'skipped' => 0, 'manual' => 0];
        foreach ($results as $result) {
            $counts[$result['status']] = ($counts[$result['status']] ?? 0) + 1;
        }

        return response()->json([
            'results' => $results,
            'counts' => $counts,
            'note' => 'Read permissions are tested against the supplied sample IDs. Missing IDs are marked SKIPPED. Write permissions are marked MANUAL because running them would create or change real WHMCS data.',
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
