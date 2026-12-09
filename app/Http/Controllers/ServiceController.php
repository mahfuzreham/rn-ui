<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Hosting\CpanelWhmDriver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

final class ServiceController
{
    public function index(): View
    {
        return view('platform-admin.services', [
            'services' => DB::table('billing_services')
                ->join('billing_customers', 'billing_customers.id', '=', 'billing_services.customer_id')
                ->leftJoin('billing_products', 'billing_products.id', '=', 'billing_services.product_id')
                ->select('billing_services.*', 'billing_customers.email', 'billing_customers.first_name', 'billing_products.name as product_name')
                ->orderByDesc('billing_services.id')->limit(300)->get(),
            'panels' => DB::table('platform_hosting_panels')->where('enabled', true)->orderBy('display_name')->get(),
            'registrars' => DB::table('platform_domain_registrars')->where('enabled', true)->orderBy('display_name')->get(),
        ]);
    }




    public function activateManual(Request $request, int $service): RedirectResponse
    {
        $data = $request->validate([
            'remote_id' => ['required', 'string', 'max:190'],
            'provider_reference' => ['nullable', 'string', 'max:190'],
        ]);
        $record = DB::table('billing_services')->where('id', $service)->first();
        abort_unless($record && $record->status === 'pending', 404);
        abort_if(in_array($record->service_type, ['hosting', 'domain'], true), 422, 'Use the provider provisioning action for hosting and domains.');
        $meta = json_decode($record->service_metadata ?? '{}', true) ?: [];
        $meta['provisioning_status'] = 'manually_provisioned';
        $meta['provider_reference'] = $data['provider_reference'] ?? null;
        DB::table('billing_services')->where('id', $service)->update([
            'status' => 'active', 'remote_id' => $data['remote_id'],
            'service_metadata' => json_encode($meta), 'updated_at' => now(),
        ]);
        return back()->with('status', 'Service marked active with the provider reference saved.');
    }

    public function provisionSpaceshipDomain(Request $request, int $service): RedirectResponse
    {
        $data = $request->validate(['registrar_key' => ['required', 'string', 'max:100']]);
        $record = DB::table('billing_services')->where('id', $service)->first();
        abort_unless($record, 404);
        abort_unless($record->status === 'pending' && $record->service_type === 'domain' && $record->domain, 409, 'Only pending domain services can be registered.');
        $registrar = DB::table('platform_domain_registrars')->where('registrar_key', $data['registrar_key'])->where('enabled', true)->first();
        abort_unless($registrar && $registrar->driver === \App\Modules\Domains\SpaceshipRegistrarDriver::class, 422, 'Select an enabled Spaceship registrar.');
        $credentials = json_decode(Crypt::decryptString($registrar->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR);
        $config = json_decode(DB::table('billing_products')->where('id', $record->product_id)->value('configuration') ?? '{}', true) ?: [];
        $contacts = [
            'registrant' => (string) ($credentials['registrant_contact_id'] ?? ''),
            'admin' => (string) ($credentials['admin_contact_id'] ?? $credentials['registrant_contact_id'] ?? ''),
            'tech' => (string) ($credentials['tech_contact_id'] ?? $credentials['registrant_contact_id'] ?? ''),
            'billing' => (string) ($credentials['billing_contact_id'] ?? $credentials['registrant_contact_id'] ?? ''),
        ];
        $driver = new \App\Modules\Domains\SpaceshipRegistrarDriver((string) ($credentials['api_key'] ?? ''), (string) ($credentials['api_secret'] ?? ''));
        $result = $driver->registerDomain([
            'domain' => $record->domain, 'years' => (int) ($config['registration_years'] ?? 1),
            'auto_renew' => (bool) ($config['auto_renew'] ?? false),
            'privacy_protection' => ['level' => (string) ($config['privacy_level'] ?? 'high'), 'userConsent' => true],
            'contacts' => $contacts,
        ]);
        $operationId = (string) ($result['operation_id'] ?? '');
        DB::table('billing_services')->where('id', $record->id)->update([
            'registrar_key' => $registrar->registrar_key,
            'remote_id' => $operationId !== '' ? $operationId : $record->domain,
            'service_metadata' => json_encode(['provisioning_status' => 'registration_submitted', 'async_operation_id' => $operationId, 'provider_response' => $result['data'] ?? []]),
            'updated_at' => now(),
        ]);
        return back()->with('status', 'Domain registration submitted to Spaceship. Refresh operation status before marking the domain active.');
    }

    public function refreshSpaceshipDomain(Request $request, int $service): RedirectResponse
    {
        $record = DB::table('billing_services')->where('id', $service)->first();
        abort_unless($record && $record->service_type === 'domain' && $record->registrar_key, 404);
        $registrar = DB::table('platform_domain_registrars')->where('registrar_key', $record->registrar_key)->first();
        abort_unless($registrar && $registrar->driver === \App\Modules\Domains\SpaceshipRegistrarDriver::class, 422);
        $credentials = json_decode(Crypt::decryptString($registrar->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR);
        $meta = json_decode($record->service_metadata ?? '{}', true) ?: [];
        $operationId = (string) ($meta['async_operation_id'] ?? '');
        abort_unless($operationId !== '', 409, 'No pending Spaceship operation ID is stored.');
        $driver = new \App\Modules\Domains\SpaceshipRegistrarDriver((string) ($credentials['api_key'] ?? ''), (string) ($credentials['api_secret'] ?? ''));
        $result = $driver->checkOperation($operationId);
        $state = strtolower((string) data_get($result, 'data.status', 'pending'));
        if ($state === 'success') {
            DB::transaction(function () use ($record, $registrar, $result): void {
                DB::table('billing_services')->where('id', $record->id)->update(['status' => 'active', 'remote_id' => $record->domain, 'service_metadata' => json_encode(['provisioning_status' => 'registered', 'provider_response' => $result['data'] ?? []]), 'updated_at' => now()]);
                $exists = DB::table('billing_domains')->where('domain', $record->domain)->exists();
                if (!$exists) DB::table('billing_domains')->insert([
                    'customer_id' => $record->customer_id, 'domain' => $record->domain, 'registrar' => $registrar->registrar_key,
                    'status' => 'active', 'registration_date' => now()->toDateString(),
                    'expiry_date' => now()->addYear()->toDateString(), 'next_due_date' => now()->addYear()->toDateString(),
                    'domain_metadata' => json_encode($result['data'] ?? []), 'created_at' => now(), 'updated_at' => now(),
                ]);
            });
            return back()->with('status', 'Spaceship reports successful registration. Domain service is now active.');
        }
        if ($state === 'failed') {
            DB::table('billing_services')->where('id', $record->id)->update(['status' => 'failed', 'service_metadata' => json_encode(['provisioning_status' => 'registration_failed', 'provider_response' => $result['data'] ?? []]), 'updated_at' => now()]);
            return back()->withErrors(['domain' => 'Spaceship reports that domain registration failed. Review provider response before retrying.']);
        }
        return back()->with('status', 'Spaceship registration is still processing. Check again later.');
    }

    public function provisionPlesk(Request $request, int $service): RedirectResponse
    {
        $data = $request->validate(['panel_key' => ['required', 'string', 'max:100']]);
        $record = DB::table('billing_services')->join('billing_customers', 'billing_customers.id', '=', 'billing_services.customer_id')
            ->leftJoin('billing_products', 'billing_products.id', '=', 'billing_services.product_id')
            ->select('billing_services.*', 'billing_customers.email', 'billing_products.configuration as product_configuration')
            ->where('billing_services.id', $service)->first();
        abort_unless($record, 404);
        abort_unless($record->status === 'pending' && $record->service_type === 'hosting', 409, 'Only pending hosting services can be provisioned by this action.');
        $panel = DB::table('platform_hosting_panels')->where('panel_key', $data['panel_key'])->where('enabled', true)->first();
        abort_unless($panel && $panel->driver === \App\Modules\Hosting\PleskXmlApiDriver::class, 422, 'Select an enabled Plesk integration.');
        $credentials = json_decode(Crypt::decryptString($panel->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR);
        $config = json_decode($record->product_configuration ?? '{}', true) ?: [];
        $package = (string) ($config['package'] ?? $config['plesk_plan'] ?? '');
        $ip = (string) ($config['ip_address'] ?? '');
        abort_unless($package !== '' && $ip !== '', 422, 'Set package/plesk_plan and ip_address in product configuration JSON.');
        abort_unless($record->domain, 422, 'Customer domain is missing.');
        $username = substr('rn' . base_convert((string) $record->id, 10, 36) . Str::lower(Str::random(4)), 0, 16);
        $password = Str::random(28) . 'A1!';
        $driver = new \App\Modules\Hosting\PleskXmlApiDriver((string) $panel->base_url, (string) ($credentials['username'] ?? ''), (string) ($credentials['password'] ?? ''));
        $result = $driver->createAccount(['username' => $username, 'domain' => $record->domain, 'package' => $package, 'ip_address' => $ip], ['password' => $password]);
        DB::table('billing_services')->where('id', $record->id)->update([
            'status' => 'active', 'username' => $username, 'remote_id' => $record->domain, 'panel_key' => $panel->panel_key,
            'service_metadata' => json_encode(['provisioning_status' => 'provisioned', 'provider_response' => $result['response'] ?? []]),
            'updated_at' => now(),
        ]);
        try {
            $mail = DB::table('platform_mail_settings')->first();
            if (!$mail || !$mail->host || !$mail->from_address) throw new \RuntimeException('SMTP is not configured.');
            config([
                'mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $mail->host, 'mail.mailers.smtp.port' => $mail->port,
                'mail.mailers.smtp.scheme' => $mail->encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.username' => $mail->username,
                'mail.mailers.smtp.password' => $mail->password_encrypted ? Crypt::decryptString($mail->password_encrypted) : null,
                'mail.from.address' => $mail->from_address, 'mail.from.name' => $mail->from_name,
            ]);
            Mail::raw("Your Plesk hosting account has been created.\nDomain: {$record->domain}\nFTP username: {$username}\nTemporary password: {$password}\nPanel: {$panel->base_url}\nPlease change your password immediately.", function ($message) use ($record): void {
                $message->to($record->email)->subject('Your ResellNom hosting account is ready');
            });
            return back()->with('status', 'Plesk subscription provisioned and login details emailed to the customer.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['provision' => 'Plesk subscription was created, but the credentials email failed. Fix SMTP and reset the password in Plesk.']);
        }
    }

    public function provisionCpanel(Request $request, int $service): RedirectResponse
    {
        $data = $request->validate(['panel_key' => ['required', 'string', 'max:100']]);
        $record = DB::table('billing_services')->join('billing_customers', 'billing_customers.id', '=', 'billing_services.customer_id')
            ->leftJoin('billing_products', 'billing_products.id', '=', 'billing_services.product_id')
            ->select('billing_services.*', 'billing_customers.email', 'billing_products.configuration as product_configuration')
            ->where('billing_services.id', $service)->first();
        abort_unless($record, 404);
        abort_unless($record->status === 'pending' && $record->service_type === 'hosting', 409, 'Only pending hosting services can be provisioned by this action.');
        $panel = DB::table('platform_hosting_panels')->where('panel_key', $data['panel_key'])->where('enabled', true)->first();
        abort_unless($panel && $panel->driver === CpanelWhmDriver::class, 422, 'Select an enabled cPanel/WHM integration.');
        $credentials = json_decode(Crypt::decryptString($panel->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR);
        $config = json_decode($record->product_configuration ?? '{}', true) ?: [];
        $package = (string) ($config['package'] ?? $config['whm_package'] ?? '');
        abort_unless($package !== '', 422, 'Set package or whm_package in the product configuration JSON.');
        abort_unless($record->domain, 422, 'Customer domain is missing.');
        $username = substr('rn' . base_convert((string) $record->id, 10, 36) . Str::lower(Str::random(4)), 0, 16);
        $password = Str::random(28) . 'A1!';
        $driver = new CpanelWhmDriver((string) $panel->base_url, (string) ($credentials['username'] ?? ''), (string) ($credentials['token'] ?? ''));
        $result = $driver->createAccount([
            'username' => $username, 'domain' => $record->domain, 'package' => $package, 'email' => $record->email,
        ], ['password' => $password]);

        DB::table('billing_services')->where('id', $record->id)->update([
            'status' => 'active', 'username' => $username, 'remote_id' => $username, 'panel_key' => $panel->panel_key,
            'service_metadata' => json_encode(['order_id' => data_get(json_decode($record->service_metadata ?? '{}', true), 'order_id'), 'provisioning_status' => 'provisioned', 'provider_response' => $result['response'] ?? []]),
            'updated_at' => now(),
        ]);

        try {
            $mail = DB::table('platform_mail_settings')->first();
            if (!$mail || !$mail->host || !$mail->from_address) throw new \RuntimeException('SMTP is not configured.');
            config([
                'mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $mail->host, 'mail.mailers.smtp.port' => $mail->port,
                'mail.mailers.smtp.scheme' => $mail->encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.username' => $mail->username,
                'mail.mailers.smtp.password' => $mail->password_encrypted ? Crypt::decryptString($mail->password_encrypted) : null,
                'mail.from.address' => $mail->from_address, 'mail.from.name' => $mail->from_name,
            ]);
            Mail::raw("Your hosting account has been created.\nDomain: {$record->domain}\nUsername: {$username}\nTemporary password: {$password}\nServer: {$panel->base_url}\nPlease sign in and change your password immediately.", function ($message) use ($record): void {
                $message->to($record->email)->subject('Your ResellNom hosting account is ready');
            });
            return back()->with('status', 'cPanel account provisioned and login details emailed to the customer.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['provision' => 'The cPanel account was created and activated, but the credentials email failed. Fix SMTP and use the provider reset workflow to issue a new password.']);
        }
    }
}
