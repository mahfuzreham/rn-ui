<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class CustomerAuthController
{
    public function login(): View|RedirectResponse
    {
        return session()->has('billing_customer_id')
            ? redirect()->route('customer.dashboard')
            : view('customer.login');
    }

    public function register(): View|RedirectResponse
    {
        return session()->has('billing_customer_id')
            ? redirect()->route('customer.dashboard')
            : view('customer.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:billing_customers,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $id = DB::table('billing_customers')->insertGetId([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'status' => 'active',
            'currency_code' => 'BDT',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $refCode = strtoupper((string) $request->query('ref', $request->input('ref', '')));
        if ($refCode !== '') {
            $affiliate = DB::table('billing_affiliates')->where('referral_code', $refCode)->where('status', 'active')->first();
            if ($affiliate && (int) $affiliate->customer_id !== $id) {
                DB::table('billing_affiliate_referrals')->insertOrIgnore([
                    'affiliate_id' => $affiliate->id, 'referred_customer_id' => $id,
                    'referral_code' => $refCode, 'attributed_at' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        $request->session()->regenerate();
        $request->session()->put('billing_customer_id', $id);
        return redirect()->route('customer.dashboard');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $customer = DB::table('billing_customers')->where('email', strtolower($data['email']))->first();
        if (!$customer || !$customer->password || $customer->status !== 'active' || !Hash::check($data['password'], $customer->password)) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $request->session()->put('billing_customer_id', (int) $customer->id);
        return redirect()->route('customer.dashboard');
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        $id = (int) $request->session()->get('billing_customer_id', 0);
        if ($id < 1) return redirect()->route('customer.login');
        $customer = DB::table('billing_customers')->where('id', $id)->first();
        if (!$customer || $customer->status !== 'active') {
            $request->session()->forget('billing_customer_id');
            return redirect()->route('customer.login');
        }
        return view('customer.dashboard', [
            'customer' => $customer,
            'orders' => DB::table('billing_orders')->where('customer_id', $id)->orderByDesc('id')->limit(20)->get(),
            'invoices' => DB::table('billing_invoices')->where('customer_id', $id)->orderByDesc('id')->limit(20)->get(),
            'services' => DB::table('billing_services')->where('customer_id', $id)->orderByDesc('id')->limit(50)->get(),
        ]);
    }


    public function forgotPassword(): View
    {
        return view('customer.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $customer = DB::table('billing_customers')->where('email', strtolower($data['email']))->first();
        if ($customer && $customer->password) {
            $token = Str::random(64);
            DB::table('billing_password_reset_tokens')->updateOrInsert(
                ['email' => strtolower($data['email'])],
                ['token' => Hash::make($token), 'created_at' => now()]
            );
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
                $url = route('customer.password.reset', ['token' => $token, 'email' => $customer->email]);
                Mail::raw("Use this secure link to reset your ResellNom password (valid for 60 minutes):\n{$url}\nIf you did not request this, ignore this email.", function ($message) use ($customer): void {
                    $message->to($customer->email)->subject('Reset your ResellNom password');
                });
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        return back()->with('status', 'If the account exists, a password reset email will be sent.');
    }

    public function resetPassword(Request $request): View
    {
        return view('customer.reset-password', ['email' => $request->query('email'), 'token' => $request->query('token')]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $record = DB::table('billing_password_reset_tokens')->where('email', strtolower($data['email']))->first();
        if (!$record || !$record->created_at || now()->diffInMinutes($record->created_at) > 60 || !Hash::check($data['token'], $record->token)) {
            return back()->withErrors(['token' => 'This password reset link is invalid or expired.']);
        }
        DB::table('billing_customers')->where('email', strtolower($data['email']))->update(['password' => Hash::make($data['password']), 'updated_at' => now()]);
        DB::table('billing_password_reset_tokens')->where('email', strtolower($data['email']))->delete();
        return redirect()->route('customer.login')->with('status', 'Password updated. You can now sign in.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('billing_customer_id');
        $request->session()->regenerateToken();
        return redirect()->route('customer.login');
    }
}
