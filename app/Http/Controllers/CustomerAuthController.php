<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('billing_customer_id');
        $request->session()->regenerateToken();
        return redirect()->route('customer.login');
    }
}
