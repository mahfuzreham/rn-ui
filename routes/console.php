<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;
use Carbon\Carbon;

Schedule::call(function (): void {
    $services = DB::table('billing_services')
        ->where('status', 'active')
        ->whereNotNull('next_due_date')
        ->whereDate('next_due_date', '<=', now()->toDateString())
        ->whereNotIn('billing_cycle', ['one_time', ''])
        ->whereNotExists(function ($query): void {
            $query->selectRaw('1')->from('billing_invoices')
                ->whereColumn('billing_invoices.service_id', 'billing_services.id')
                ->where('billing_invoices.status', 'unpaid');
        })
        ->orderBy('id')->limit(500)->get();

    foreach ($services as $service) {
        DB::transaction(function () use ($service): void {
            $due = Carbon::parse($service->next_due_date);
            $cycleKey = 'service:' . $service->id . ':' . $due->toDateString();
            if (DB::table('billing_invoices')->where('billing_cycle_key', $cycleKey)->exists()) return;

            $amount = (float) ($service->recurring_amount ?? 0);
            if ($amount <= 0 || !$service->currency_code) return;
            $invoiceId = DB::table('billing_invoices')->insertGetId([
                'customer_id' => $service->customer_id,
                'service_id' => $service->id,
                'billing_cycle_key' => $cycleKey,
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
                'status' => 'unpaid',
                'currency_code' => $service->currency_code,
                'subtotal' => $amount, 'tax' => 0, 'total' => $amount, 'balance' => $amount,
                'issued_at' => now()->toDateString(), 'due_at' => now()->addDays(3)->toDateString(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('billing_invoice_items')->insert([
                'invoice_id' => $invoiceId,
                'description' => 'Service renewal #' . $service->id . ' (' . $service->billing_cycle . ')',
                'amount' => $amount, 'taxed_amount' => $amount,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $next = match ($service->billing_cycle) {
                'quarterly' => $due->copy()->addMonthsNoOverflow(3),
                'semi_annually' => $due->copy()->addMonthsNoOverflow(6),
                'annually' => $due->copy()->addYearNoOverflow(),
                'biennially' => $due->copy()->addYears(2),
                'triennially' => $due->copy()->addYears(3),
                default => $due->copy()->addMonthNoOverflow(),
            };
            DB::table('billing_services')->where('id', $service->id)->update([
                'next_due_date' => $next->toDateString(), 'updated_at' => now(),
            ]);
        });
    }
})->dailyAt('01:30')->name('billing-recurring-invoices')->withoutOverlapping();


Schedule::call(function (): void {
    \\App\\Services\\AffiliateCommissionService::releaseMatured();
})->dailyAt('02:00')->name('affiliate-release-matured')->withoutOverlapping();

