<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

final class PlatformAdminController
{
    public function login(): View|RedirectResponse
    {
        if (session('platform_admin_id')) return redirect()->route('admin.dashboard');
        return view('platform-admin.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required','email','max:190'], 'password' => ['required','string','max:200']]);
        $admin = DB::table('platform_admins')->where('email', strtolower($data['email']))->first();

        // Bootstrap access is allowed only until the first database admin is created.
        if (!$admin && DB::table('platform_admins')->count() === 0) {
            $bootstrapEmail = strtolower((string) env('PLATFORM_BOOTSTRAP_ADMIN_EMAIL'));
            $bootstrapPassword = (string) env('PLATFORM_BOOTSTRAP_ADMIN_PASSWORD');
            if ($bootstrapEmail !== '' && strlen($bootstrapPassword) >= 16 &&
                hash_equals($bootstrapEmail, strtolower($data['email'])) &&
                hash_equals($bootstrapPassword, $data['password'])) {
                $id = DB::table('platform_admins')->insertGetId([
                    'name' => 'Platform Owner',
                    'email' => $bootstrapEmail,
                    'password' => Hash::make($bootstrapPassword),
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $admin = DB::table('platform_admins')->where('id', $id)->first();
            }
        }

        if (!$admin || $admin->status !== 'active' || !Hash::check($data['password'], $admin->password)) {
            return back()->withErrors(['email' => 'Invalid administrator credentials.'])->onlyInput('email');
        }

        DB::table('platform_admins')->where('id', $admin->id)->update(['last_login_at' => now(), 'updated_at' => now()]);
        $request->session()->regenerate();
        $request->session()->put('platform_admin_id', (int) $admin->id);
        $request->session()->put('platform_admin_last_activity', now()->timestamp);
        return redirect()->route('admin.dashboard');
    }

    public function dashboard(): View
    {
        return view('platform-admin.dashboard', [
            'counts' => [
                'admins' => DB::table('platform_admins')->count(),
                'customers' => DB::table('billing_customers')->count(),
                'modules' => DB::table('platform_modules')->count(),
                'gateways' => DB::table('platform_payment_gateways')->count(),
                'panels' => DB::table('platform_hosting_panels')->count(),
                'registrars' => DB::table('platform_domain_registrars')->count(),
            ],
            'modules' => DB::table('platform_modules')->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function modules(): View
    {
        return view('platform-admin.modules', ['modules' => DB::table('platform_modules')->orderBy('name')->get()]);
    }

    public function storeModule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'module_key' => ['required','alpha_dash','max:100'],
            'name' => ['required','string','max:150'],
            'version' => ['required','string','max:40'],
            'type' => ['required','in:registrar,hosting_panel,payment_gateway,notification,addon'],
            'provider' => ['nullable','string','max:150'],
            'description' => ['nullable','string','max:2000'],
        ]);
        DB::table('platform_modules')->updateOrInsert(
            ['module_key' => $data['module_key']],
            [...$data, 'status' => 'inactive', 'updated_at' => now(), 'created_at' => now()]
        );
        return back()->with('status', 'Module registered. It remains inactive until its driver is installed and configured.');
    }

    public function toggleModule(Request $request, string $module): RedirectResponse
    {
        $record = DB::table('platform_modules')->where('module_key', $module)->first();
        abort_unless($record, 404);
        $status = $record->status === 'active' ? 'inactive' : 'active';
        if ($status === 'active') {
            abort_unless(class_exists((string) $record->provider), 422, 'Module provider class is not installed. Module remains inactive.');
        }
        DB::table('platform_modules')->where('id', $record->id)->update(['status' => $status, 'updated_at' => now()]);
        return back()->with('status', 'Module status updated.');
    }

    public function settings(): View
    {
        return view('platform-admin.settings', [
            'mail' => DB::table('platform_mail_settings')->first(),
            'gatewayCount' => DB::table('platform_payment_gateways')->count(),
            'panelCount' => DB::table('platform_hosting_panels')->count(),
            'registrarCount' => DB::table('platform_domain_registrars')->count(),
        ]);
    }

    public function saveMail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'host' => ['required','string','max:190'],
            'port' => ['required','integer','between:1,65535'],
            'encryption' => ['nullable','in:tls,ssl'],
            'username' => ['nullable','string','max:190'],
            'password' => ['nullable','string','max:500'],
            'from_address' => ['required','email','max:190'],
            'from_name' => ['required','string','max:150'],
        ]);
        $existing = DB::table('platform_mail_settings')->first();
        $password = filled($data['password'] ?? null) ? Crypt::encryptString($data['password']) : ($existing->password_encrypted ?? null);
        $payload = [
            'mailer' => 'smtp', 'host' => $data['host'], 'port' => $data['port'],
            'encryption' => $data['encryption'] ?? null, 'username' => $data['username'] ?? null,
            'password_encrypted' => $password, 'from_address' => $data['from_address'],
            'from_name' => $data['from_name'], 'updated_at' => now(),
        ];
        if ($existing) DB::table('platform_mail_settings')->where('id', $existing->id)->update($payload);
        else DB::table('platform_mail_settings')->insert([...$payload, 'created_at' => now()]);
        return back()->with('status', 'SMTP settings saved with encrypted password.');
    }

    public function sendMailTest(Request $request): RedirectResponse
    {
        $data = $request->validate(['test_email' => ['required','email','max:190']]);
        $mail = DB::table('platform_mail_settings')->first();
        abort_unless($mail && $mail->host && $mail->from_address, 422, 'Configure SMTP first.');
        try {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $mail->host,
                'mail.mailers.smtp.port' => $mail->port,
                'mail.mailers.smtp.scheme' => $mail->encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.url' => null,
                'mail.mailers.smtp.username' => $mail->username,
                'mail.mailers.smtp.password' => $mail->password_encrypted ? Crypt::decryptString($mail->password_encrypted) : null,
                'mail.from.address' => $mail->from_address,
                'mail.from.name' => $mail->from_name,
            ]);
            Mail::raw('ResellNom SMTP test message. Your mail transport is working.', function ($message) use ($data): void {
                $message->to($data['test_email'])->subject('ResellNom SMTP test');
            });
            return back()->with('status', 'SMTP test email sent.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['smtp' => 'SMTP test failed. Verify host, port, TLS mode and credentials.']);
        }
    }


    public function integrations(): View
    {
        return view('platform-admin.integrations', [
            'gateways' => DB::table('platform_payment_gateways')->orderBy('display_name')->get(),
            'panels' => DB::table('platform_hosting_panels')->orderBy('display_name')->get(),
            'registrars' => DB::table('platform_domain_registrars')->orderBy('display_name')->get(),
        ]);
    }

    public function saveIntegration(Request $request, string $type): RedirectResponse
    {
        abort_unless(in_array($type, ['gateway', 'panel', 'registrar'], true), 404);
        $data = $request->validate([
            'key' => ['required', 'alpha_dash', 'max:100'],
            'display_name' => ['required', 'string', 'max:150'],
            'driver' => ['required', 'string', 'max:100'],
            'base_url' => ['nullable', 'url', 'max:500'],
            'credentials' => ['nullable', 'array'],
            'test_mode' => ['nullable', 'boolean'],
        ]);
        $table = match ($type) { 'gateway' => 'platform_payment_gateways', 'panel' => 'platform_hosting_panels', default => 'platform_domain_registrars' };
        $keyColumn = match ($type) { 'gateway' => 'gateway_key', 'panel' => 'panel_key', default => 'registrar_key' };
        $existing = DB::table($table)->where($keyColumn, $data['key'])->first();
        $credentials = isset($data['credentials']) ? Crypt::encryptString(json_encode($data['credentials'], JSON_THROW_ON_ERROR)) : ($existing->credentials_encrypted ?? null);
        $payload = ['display_name' => $data['display_name'], 'driver' => $data['driver'], 'credentials_encrypted' => $credentials, 'enabled' => false, 'updated_at' => now()];
        if ($type === 'panel') $payload['base_url'] = $data['base_url'] ?? null;
        if ($type === 'gateway') {
            $payload['test_mode'] = (bool) ($data['test_mode'] ?? true);
            $payload['supported_currencies'] = json_encode(['BDT', 'USD']);
        }
        if ($existing) DB::table($table)->where($keyColumn, $data['key'])->update($payload);
        else DB::table($table)->insert([$keyColumn => $data['key'], ...$payload, 'created_at' => now()]);
        return back()->with('status', ucfirst($type).' saved disabled. Install and test its provider driver before enabling.');
    }


    public function testIntegration(string $type, string $key): RedirectResponse
    {
        abort_unless(in_array($type, ['gateway', 'panel', 'registrar'], true), 404);
        $table = match ($type) { 'gateway' => 'platform_payment_gateways', 'panel' => 'platform_hosting_panels', default => 'platform_domain_registrars' };
        $keyColumn = match ($type) { 'gateway' => 'gateway_key', 'panel' => 'panel_key', default => 'registrar_key' };
        $record = DB::table($table)->where($keyColumn, $key)->first();
        abort_unless($record, 404);
        try {
            $credentials = $record->credentials_encrypted ? json_decode(Crypt::decryptString($record->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR) : [];
            if ($type === 'gateway' && $record->driver === \\App\\Modules\\Payments\\ShurjoPayV2Driver::class) {
                $driver = new \\App\\Modules\\Payments\\ShurjoPayV2Driver((string) ($credentials['username'] ?? ''), (string) ($credentials['password'] ?? ''), (string) ($credentials['prefix'] ?? ''), (bool) $record->test_mode);
                $driver->testConnection();
            } elseif ($type === 'gateway' && $record->driver === \\App\\Modules\\Payments\\BkashTokenizedCheckoutDriver::class) {
                $driver = new \\App\\Modules\\Payments\\BkashTokenizedCheckoutDriver((string) ($credentials['app_key'] ?? ''), (string) ($credentials['app_secret'] ?? ''), (string) ($credentials['username'] ?? ''), (string) ($credentials['password'] ?? ''), (bool) $record->test_mode);
                $driver->testConnection();
            } elseif ($type === 'panel' && $record->driver === \\App\\Modules\\Hosting\\CpanelWhmDriver::class) {
                $driver = new \\App\\Modules\\Hosting\\CpanelWhmDriver((string) $record->base_url, (string) ($credentials['username'] ?? ''), (string) ($credentials['token'] ?? ''));
                $driver->testConnection();
            } elseif ($type === 'panel' && $record->driver === \\App\\Modules\\Hosting\\PleskXmlApiDriver::class) {
                $driver = new \\App\\Modules\\Hosting\\PleskXmlApiDriver((string) $record->base_url, (string) ($credentials['username'] ?? ''), (string) ($credentials['password'] ?? ''));
                $driver->testConnection();
            } elseif ($type === 'registrar' && $record->driver === \\App\\Modules\\Domains\\SpaceshipRegistrarDriver::class) {
                $driver = new \\App\\Modules\\Domains\\SpaceshipRegistrarDriver((string) ($credentials['api_key'] ?? ''), (string) ($credentials['api_secret'] ?? ''));
                $driver->testConnection();
            } else {
                return back()->withErrors(['integration' => 'No safe built-in connection tester exists for this driver yet.']);
            }
            DB::table($table)->where('id', $record->id)->update(['enabled' => true, 'updated_at' => now()]);
            return back()->with('status', 'Provider connection test passed. Integration enabled.');
        } catch (\\Throwable $exception) {
            report($exception);
            return back()->withErrors(['integration' => 'Connection test failed. Verify endpoint, credentials, API scopes and TLS certificate.']);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('platform_admin_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}