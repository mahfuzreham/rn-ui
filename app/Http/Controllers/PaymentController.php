<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Payments\BkashTokenizedCheckoutDriver;
use App\Modules\Payments\ShurjoPayV2Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use App\Services\AffiliateCommissionService;
use Illuminate\View\View;
use RuntimeException;

final class PaymentController
{
    private function bkashDriver(): BkashTokenizedCheckoutDriver
    {
        $gateway = DB::table('platform_payment_gateways')->where('gateway_key', 'bkash')->where('enabled', true)->first();
        abort_unless($gateway && $gateway->driver === BkashTokenizedCheckoutDriver::class, 503, 'bKash gateway is not configured and enabled.');
        $credentials = json_decode(Crypt::decryptString($gateway->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR);
        return new BkashTokenizedCheckoutDriver(
            (string) ($credentials['app_key'] ?? ''),
            (string) ($credentials['app_secret'] ?? ''),
            (string) ($credentials['username'] ?? ''),
            (string) ($credentials['password'] ?? ''),
            (bool) $gateway->test_mode,
        );
    }

    public function checkout(Request $request, int $invoice): RedirectResponse
    {
        $customerId = (int) $request->session()->get('billing_customer_id', 0);
        abort_unless($customerId > 0, 401);
        $record = DB::table('billing_invoices')->where('id', $invoice)->where('customer_id', $customerId)->where('status', 'unpaid')->first();
        abort_unless($record, 404);
        abort_unless($record->currency_code === 'BDT' && (float) $record->balance > 0, 422, 'bKash accepts positive BDT invoices only.');
        $customer = DB::table('billing_customers')->where('id', $customerId)->first();
        $driver = $this->bkashDriver();
        $checkout = $driver->createCheckout((array) $record, (array) $customer, [
            'callback_url' => route('payments.bkash.callback', [], true),
        ]);
        DB::table('billing_payments')->insert([
            'customer_id' => $customerId, 'gateway' => 'bkash', 'transaction_id' => $checkout['reference'],
            'status' => 'pending', 'amount' => $record->balance, 'fees' => 0, 'currency_code' => 'BDT',
            'legacy_snapshot' => json_encode(['invoice_id' => $record->id, 'checkout_reference' => $checkout['reference']]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect()->away($checkout['checkout_url']);
    }


    private function shurjoPayDriver(): ShurjoPayV2Driver
    {
        $gateway = DB::table('platform_payment_gateways')->where('gateway_key', 'shurjopay')->where('enabled', true)->first();
        abort_unless($gateway && $gateway->driver === ShurjoPayV2Driver::class, 503, 'shurjoPay gateway is not configured and enabled.');
        $credentials = json_decode(Crypt::decryptString($gateway->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR);
        return new ShurjoPayV2Driver((string) ($credentials['username'] ?? ''), (string) ($credentials['password'] ?? ''), (string) ($credentials['prefix'] ?? ''), (bool) $gateway->test_mode);
    }

    public function checkoutShurjoPay(Request $request, int $invoice): RedirectResponse
    {
        $customerId = (int) $request->session()->get('billing_customer_id', 0);
        abort_unless($customerId > 0, 401);
        $record = DB::table('billing_invoices')->where('id', $invoice)->where('customer_id', $customerId)->where('status', 'unpaid')->first();
        abort_unless($record && $record->currency_code === 'BDT' && (float) $record->balance > 0, 404);
        $customer = DB::table('billing_customers')->where('id', $customerId)->first();
        $checkout = $this->shurjoPayDriver()->createCheckout((array) $record, (array) $customer, [
            'return_url' => route('payments.shurjopay.callback', [], true),
            'cancel_url' => route('payments.shurjopay.callback', [], true),
            'client_ip' => $request->ip(),
        ]);
        DB::table('billing_payments')->insert([
            'customer_id' => $customerId, 'gateway' => 'shurjopay', 'transaction_id' => $checkout['reference'],
            'status' => 'pending', 'amount' => $record->balance, 'fees' => 0, 'currency_code' => 'BDT',
            'legacy_snapshot' => json_encode(['invoice_id' => $record->id, 'checkout_reference' => $checkout['reference']]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect()->away($checkout['checkout_url']);
    }

    public function shurjoPayCallback(Request $request): RedirectResponse
    {
        $reference = (string) ($request->input('order_id') ?? $request->input('sp_order_id') ?? '');
        $payment = DB::table('billing_payments')->where('gateway', 'shurjopay')->where('transaction_id', $reference)->first();
        if (!$payment) return redirect()->route('customer.login')->withErrors(['payment' => 'shurjoPay payment reference was not found.']);
        if ($payment->status === 'completed') return redirect()->route('customer.dashboard')->with('status', 'Your payment is already confirmed.');
        try {
            $verified = $this->shurjoPayDriver()->verifyWebhook(['order_id' => $reference], []);
            abort_unless(($verified['success'] ?? false) && strtolower((string) ($verified['status'] ?? '')) === 'success', 409, 'shurjoPay has not verified a successful payment.');
            DB::transaction(function () use ($payment, $verified): void {
                $snapshot = json_decode($payment->legacy_snapshot ?? '{}', true) ?: [];
                $invoice = DB::table('billing_invoices')->where('id', (int) ($snapshot['invoice_id'] ?? 0))->lockForUpdate()->first();
                abort_unless($invoice, 404);
                if ($invoice->status === 'paid') return;
                $expected = number_format((float) $invoice->balance, 2, '.', '');
                abort_unless(($verified['currency'] ?? '') === 'BDT' && ($verified['amount'] ?? '') === $expected, 409, 'shurjoPay amount or currency does not match the invoice.');
                $trx = (string) ($verified['transaction_id'] ?? '');
                abort_unless($trx !== '', 409, 'shurjoPay did not return a transaction ID.');
                $snapshot['provider_transaction_id'] = $trx;
                $snapshot['provider_response'] = $verified['raw'] ?? [];
                DB::table('billing_payments')->where('id', $payment->id)->update(['status' => 'completed', 'paid_at' => now(), 'legacy_snapshot' => json_encode($snapshot), 'updated_at' => now()]);
                DB::table('billing_payment_allocations')->insert(['payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'allocated_amount' => $invoice->balance, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('billing_invoices')->where('id', $invoice->id)->update(['status' => 'paid', 'balance' => 0, 'paid_at' => now(), 'updated_at' => now()]);
                AffiliateCommissionService::recordPaidInvoice($invoice);
                if ($invoice->order_id) {
                    $order = DB::table('billing_orders')->where('id', $invoice->order_id)->lockForUpdate()->first();
                    if ($order && $order->status !== 'paid') {
                        DB::table('billing_orders')->where('id', $order->id)->update(['status' => 'paid', 'approved_at' => now(), 'updated_at' => now()]);
                        $meta = json_decode($order->order_data ?? '{}', true) ?: [];
                        DB::table('billing_services')->insert([
                            'customer_id' => $order->customer_id, 'product_id' => $meta['product_id'] ?? null,
                            'service_type' => $meta['product_type'] ?? 'hosting', 'domain' => $meta['domain'] ?? null,
                            'status' => 'pending', 'recurring_amount' => $meta['recurring_amount'] ?? $order->total,
                            'currency_code' => $order->currency_code, 'billing_cycle' => $meta['billing_cycle'] ?? null,
                            'registration_date' => now()->toDateString(),
                            'next_due_date' => match ($meta['billing_cycle'] ?? 'monthly') { 'one_time' => null, 'quarterly' => now()->addMonths(3)->toDateString(), 'semi_annually' => now()->addMonths(6)->toDateString(), 'annually' => now()->addYear()->toDateString(), 'biennially' => now()->addYears(2)->toDateString(), 'triennially' => now()->addYears(3)->toDateString(), default => now()->addMonth()->toDateString() },
                            'service_metadata' => json_encode(['order_id' => $order->id, 'provisioning_status' => 'awaiting_provider']),
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
            });
            return redirect()->route('customer.dashboard')->with('status', 'shurjoPay payment verified. Your service is awaiting provisioning.');
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->route('customer.dashboard')->withErrors(['payment' => 'shurjoPay payment is not yet verified. Contact support before retrying checkout.']);
        }
    }

    public function bkashCallback(Request $request): RedirectResponse
    {
        $payload = $request->all();
        $paymentId = (string) ($payload['paymentID'] ?? '');
        if ($paymentId === '') return redirect()->route('customer.login')->withErrors(['payment' => 'Payment callback did not include a payment reference.']);
        $payment = DB::table('billing_payments')->where('gateway', 'bkash')->where('transaction_id', $paymentId)->first();
        if (!$payment) return redirect()->route('customer.login')->withErrors(['payment' => 'Payment reference was not found.']);
        if ($payment->status === 'completed') return redirect()->route('customer.dashboard')->with('status', 'Your payment is already confirmed.');
        if (($payload['status'] ?? '') !== 'success') {
            DB::table('billing_payments')->where('id', $payment->id)->update(['status' => 'failed', 'updated_at' => now()]);
            return redirect()->route('customer.dashboard')->withErrors(['payment' => 'bKash payment was not completed.']);
        }

        try {
            $verified = $this->bkashDriver()->verifyWebhook($payload, []);
            DB::transaction(function () use ($payment, $verified): void {
                $invoice = DB::table('billing_invoices')->where('id', (int) data_get(json_decode($payment->legacy_snapshot ?? '{}', true), 'invoice_id'))->lockForUpdate()->first();
                abort_unless($invoice, 404);
                if ($invoice->status === 'paid') {
                    DB::table('billing_payments')->where('id', $payment->id)->update(['status' => 'completed', 'updated_at' => now()]);
                    return;
                }
                $expected = number_format((float) $invoice->balance, 2, '.', '');
                abort_unless(($verified['status'] ?? '') === 'Completed' && ($verified['currency'] ?? '') === 'BDT' && ($verified['amount'] ?? '') === $expected, 409, 'Provider amount, currency or status does not match the invoice.');
                $trx = (string) ($verified['transaction_id'] ?? '');
                abort_unless($trx !== '', 409, 'bKash did not return a transaction ID.');
                abort_if(DB::table('billing_payments')->where('gateway', 'bkash')->where('id', '<>', $payment->id)->where('legacy_snapshot', 'like', '%'.$trx.'%')->exists(), 409, 'This bKash transaction has already been recorded.');
                $snapshot = json_decode($payment->legacy_snapshot ?? '{}', true) ?: [];
                $snapshot['provider_transaction_id'] = $trx;
                $snapshot['provider_response'] = $verified['raw'] ?? [];
                DB::table('billing_payments')->where('id', $payment->id)->update(['status' => 'completed', 'paid_at' => now(), 'legacy_snapshot' => json_encode($snapshot), 'updated_at' => now()]);
                DB::table('billing_payment_allocations')->insert([
                    'payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'allocated_amount' => $invoice->balance,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('billing_invoices')->where('id', $invoice->id)->update(['status' => 'paid', 'balance' => 0, 'paid_at' => now(), 'updated_at' => now()]);
                AffiliateCommissionService::recordPaidInvoice($invoice);
                if ($invoice->order_id) {
                    $order = DB::table('billing_orders')->where('id', $invoice->order_id)->lockForUpdate()->first();
                    if ($order && $order->status !== 'paid') {
                        DB::table('billing_orders')->where('id', $order->id)->update(['status' => 'paid', 'approved_at' => now(), 'updated_at' => now()]);
                        $meta = json_decode($order->order_data ?? '{}', true) ?: [];
                        $exists = DB::table('billing_services')->where('service_metadata', 'like', '%"order_id":'.$order->id.'%')->exists();
                        if (!$exists) {
                            DB::table('billing_services')->insert([
                                'customer_id' => $order->customer_id, 'product_id' => $meta['product_id'] ?? null,
                                'service_type' => $meta['product_type'] ?? 'hosting', 'domain' => $meta['domain'] ?? null,
                                'status' => 'pending', 'recurring_amount' => $meta['recurring_amount'] ?? $order->total,
                                'currency_code' => $order->currency_code, 'billing_cycle' => $meta['billing_cycle'] ?? null,
                                'registration_date' => now()->toDateString(),
                                'next_due_date' => match ($meta['billing_cycle'] ?? 'monthly') { 'one_time' => null, 'quarterly' => now()->addMonths(3)->toDateString(), 'semi_annually' => now()->addMonths(6)->toDateString(), 'annually' => now()->addYear()->toDateString(), 'biennially' => now()->addYears(2)->toDateString(), 'triennially' => now()->addYears(3)->toDateString(), default => now()->addMonth()->toDateString() },
                                'service_metadata' => json_encode(['order_id' => $order->id, 'provisioning_status' => 'awaiting_provider']),
                                'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                    }
                }
            });
            return redirect()->route('customer.dashboard')->with('status', 'bKash payment verified. Your service is awaiting provisioning.');
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->route('customer.dashboard')->withErrors(['payment' => 'We could not verify the payment yet. Contact support with your bKash payment reference; do not pay again until checked.']);
        }
    }
}
