<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AffiliateCommissionService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

final class BillingController
{
    public function catalog(): View
    {
        return view('customer.catalog', ['products' => DB::table('billing_products')->where('status', 'active')->where('is_public', true)->orderBy('product_type')->orderBy('price')->get()]);
    }


    public function checkDomainAvailability(Request $request): RedirectResponse
    {
        $data = $request->validate(['domain' => ['required', 'string', 'max:253']]);
        if (!filter_var($data['domain'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return back()->withErrors(['domain' => 'Enter a valid domain name.'])->withInput();
        }
        $registrar = DB::table('platform_domain_registrars')->where('enabled', true)->where('driver', \App\Modules\Domains\SpaceshipRegistrarDriver::class)->orderBy('id')->first();
        abort_unless($registrar, 503, 'No enabled domain registrar is available.');
        $credentials = json_decode(Crypt::decryptString($registrar->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR);
        $driver = new \App\Modules\Domains\SpaceshipRegistrarDriver((string) ($credentials['api_key'] ?? ''), (string) ($credentials['api_secret'] ?? ''));
        $result = $driver->checkAvailability(strtolower($data['domain']));
        return back()->with('domain_check_result', $result['data'] ?? $result)->withInput();
    }

    public function order(Request $request, int $product): RedirectResponse
    {
        $customerId = (int) $request->session()->get('billing_customer_id', 0);
        abort_unless($customerId > 0, 401);
        $item = DB::table('billing_products')->where('id', $product)->where('status', 'active')->where('is_public', true)->first();
        abort_unless($item, 404);
        $data = $request->validate(['domain' => [$item->product_type === 'domain' || in_array($item->product_type, ['hosting', 'vps', 'dedicated'], true) ? 'required' : 'nullable', 'string', 'max:253']]);
        if (!empty($data['domain']) && !filter_var($data['domain'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) return back()->withErrors(['domain' => 'Enter a valid domain name.']);
        $orderId = DB::transaction(function () use ($customerId, $item, $data): int {
            $orderNumber = 'RN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));
            $total = (float) $item->price + (float) $item->setup_fee;
            $orderId = DB::table('billing_orders')->insertGetId([
                'customer_id' => $customerId, 'order_number' => $orderNumber, 'status' => 'pending',
                'total' => $total, 'currency_code' => $item->currency_code,
                'order_data' => json_encode(['product_id' => $item->id, 'product_name' => $item->name, 'product_type' => $item->product_type, 'billing_cycle' => $item->billing_cycle, 'domain' => $data['domain'] ?? null, 'recurring_amount' => $item->price]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $invoiceNumber = 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));
            $invoiceId = DB::table('billing_invoices')->insertGetId([
                'customer_id' => $customerId, 'order_id' => $orderId, 'invoice_number' => $invoiceNumber, 'status' => 'unpaid',
                'currency_code' => $item->currency_code, 'subtotal' => $total, 'tax' => 0, 'total' => $total,
                'balance' => $total, 'issued_at' => now()->toDateString(), 'due_at' => now()->addDays(3)->toDateString(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('billing_invoice_items')->insert([
                'invoice_id' => $invoiceId, 'description' => $item->name . ' (' . $item->billing_cycle . ')',
                'amount' => $total, 'taxed_amount' => $total, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('billing_orders')->where('id', $orderId)->update(['order_data' => json_encode(['product_id' => $item->id, 'product_name' => $item->name, 'product_type' => $item->product_type, 'billing_cycle' => $item->billing_cycle, 'domain' => $data['domain'] ?? null, 'recurring_amount' => $item->price, 'invoice_id' => $invoiceId])]);
            return $orderId;
        });
        return redirect()->route('customer.dashboard')->with('status', 'Order submitted. An invoice has been created; complete payment to continue.');
    }

    public function products(): View
    {
        return view('platform-admin.products', ['products' => DB::table('billing_products')->orderByDesc('id')->get()]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'sku' => ['nullable', 'alpha_dash', 'max:80', 'unique:billing_products,sku'],
            'product_type' => ['required', 'in:hosting,domain,vps,dedicated,ssl,other'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'setup_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'currency_code' => ['required', 'in:BDT,USD,EUR'],
            'billing_cycle' => ['required', 'in:one_time,monthly,quarterly,semi_annually,annually,biennially,triennially'],
            'configuration' => ['nullable', 'string', 'max:10000'],
        ]);
        $configuration = [];
        if (filled($data['configuration'] ?? null)) {
            $configuration = json_decode($data['configuration'], true);
            if (!is_array($configuration) || json_last_error() !== JSON_ERROR_NONE) {
                return back()->withErrors(['configuration' => 'Configuration must be valid JSON.'])->withInput();
            }
        }
        DB::table('billing_products')->insert([
            'name' => $data['name'], 'sku' => $data['sku'] ?? null, 'product_type' => $data['product_type'],
            'description' => $data['description'] ?? null, 'price' => $data['price'], 'setup_fee' => $data['setup_fee'] ?? 0,
            'currency_code' => $data['currency_code'], 'billing_cycle' => $data['billing_cycle'],
            'configuration' => json_encode($configuration), 'status' => 'active', 'is_public' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return back()->with('status', 'Product created and published to the customer catalog.');
    }

    public function orders(): View
    {
        return view('platform-admin.orders', [
            'orders' => DB::table('billing_orders')->join('billing_customers', 'billing_customers.id', '=', 'billing_orders.customer_id')
                ->select('billing_orders.*', 'billing_customers.email', 'billing_customers.first_name', 'billing_customers.last_name')
                ->orderByDesc('billing_orders.id')->limit(200)->get(),
        ]);
    }

    public function recordManualPayment(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'transaction_id' => ['required', 'string', 'max:190'],
            'gateway' => ['required', 'string', 'max:80'],
        ]);
        DB::transaction(function () use ($order, $data): void {
            $record = DB::table('billing_orders')->where('id', $order)->lockForUpdate()->first();
            abort_unless($record, 404);
            abort_if($record->status === 'paid', 409, 'Order is already paid.');
            $meta = json_decode($record->order_data ?? '{}', true) ?: [];
            $invoice = DB::table('billing_invoices')->where('id', (int) ($meta['invoice_id'] ?? 0))->where('customer_id', $record->customer_id)->where('status', 'unpaid')->first();
            abort_unless($invoice, 409, 'No unpaid invoice found for this customer.');
            $duplicate = DB::table('billing_payments')->where('transaction_id', $data['transaction_id'])->exists();
            abort_if($duplicate, 409, 'Transaction ID already recorded.');
            $paymentId = DB::table('billing_payments')->insertGetId([
                'customer_id' => $record->customer_id, 'gateway' => $data['gateway'], 'transaction_id' => $data['transaction_id'],
                'status' => 'completed', 'amount' => $invoice->balance, 'fees' => 0, 'currency_code' => $invoice->currency_code,
                'paid_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('billing_payment_allocations')->insert([
                'payment_id' => $paymentId, 'invoice_id' => $invoice->id, 'allocated_amount' => $invoice->balance,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('billing_invoices')->where('id', $invoice->id)->update(['status' => 'paid', 'balance' => 0, 'paid_at' => now(), 'updated_at' => now()]);
            AffiliateCommissionService::recordPaidInvoice($invoice);
            DB::table('billing_orders')->where('id', $record->id)->update(['status' => 'paid', 'approved_at' => now(), 'updated_at' => now()]);
            DB::table('billing_services')->insert([
                'customer_id' => $record->customer_id, 'product_id' => $meta['product_id'] ?? null,
                'service_type' => $meta['product_type'] ?? 'hosting', 'status' => 'pending',
                'domain' => $meta['domain'] ?? null,
                'recurring_amount' => $meta['recurring_amount'] ?? $record->total, 'currency_code' => $record->currency_code,
                'billing_cycle' => $meta['billing_cycle'] ?? null, 'registration_date' => now()->toDateString(),
                'next_due_date' => match ($meta['billing_cycle'] ?? 'monthly') { 'one_time' => null, 'quarterly' => now()->addMonths(3)->toDateString(), 'semi_annually' => now()->addMonths(6)->toDateString(), 'annually' => now()->addYear()->toDateString(), 'biennially' => now()->addYears(2)->toDateString(), 'triennially' => now()->addYears(3)->toDateString(), default => now()->addMonth()->toDateString() }, 'service_metadata' => json_encode(['order_id' => $record->id, 'provisioning_status' => 'awaiting_provider']),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        return back()->with('status', 'Manual payment recorded. Invoice is paid; service is pending provider provisioning.');
    }
}
