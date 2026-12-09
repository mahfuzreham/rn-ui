<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('migration_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('source_key', 64)->unique();
            $table->string('source_name', 120);
            $table->string('source_version', 40)->nullable();
            $table->string('source_prefix', 32);
            $table->string('snapshot_reference', 190)->nullable();
            $table->char('snapshot_checksum', 64)->nullable();
            $table->string('status', 24)->default('discovered');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('migration_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('migration_source_id')->constrained('migration_sources');
            $table->string('source_table', 120);
            $table->string('target_table', 120)->nullable();
            $table->string('status', 24)->default('pending');
            $table->unsignedBigInteger('last_source_id')->nullable();
            $table->unsignedBigInteger('read_count')->default(0);
            $table->unsignedBigInteger('inserted_count')->default(0);
            $table->unsignedBigInteger('updated_count')->default(0);
            $table->unsignedBigInteger('skipped_count')->default(0);
            $table->unsignedBigInteger('failed_count')->default(0);
            $table->char('batch_checksum', 64)->nullable();
            $table->text('failure_summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['migration_source_id', 'source_table', 'status'], 'migration_batches_lookup_idx');
        });

        Schema::create('legacy_id_maps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('migration_source_id')->constrained('migration_sources');
            $table->string('source_table', 120);
            $table->unsignedBigInteger('source_id');
            $table->string('target_table', 120);
            $table->unsignedBigInteger('target_id');
            $table->timestamps();
            $table->unique(['migration_source_id', 'source_table', 'source_id'], 'legacy_id_map_source_unique');
            $table->index(['target_table', 'target_id'], 'legacy_id_map_target_idx');
        });

        Schema::create('migration_row_errors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('migration_source_id')->constrained('migration_sources');
            $table->string('source_table', 120);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('error_code', 80);
            $table->text('message');
            $table->string('resolution_status', 24)->default('open');
            $table->timestamps();
            $table->index(['migration_source_id', 'source_table', 'resolution_status'], 'migration_errors_lookup_idx');
        });

        Schema::create('billing_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->index();
            $table->string('first_name', 120)->nullable();
            $table->string('last_name', 120)->nullable();
            $table->string('company_name')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('status', 32)->default('active');
            $table->string('currency_code', 3)->nullable();
            $table->string('language', 12)->nullable();
            $table->string('country_code', 2)->nullable();
            $table->string('legacy_source_key', 64)->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->json('profile_data')->nullable();
            $table->timestamp('legacy_created_at')->nullable();
            $table->timestamp('legacy_updated_at')->nullable();
            $table->timestamps();
            $table->unique(['legacy_source_key', 'legacy_whmcs_id'], 'billing_customer_legacy_unique');
        });

        Schema::create('billing_products', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 190);
            $table->string('product_type', 48)->default('hosting');
            $table->string('status', 24)->default('active');
            $table->text('description')->nullable();
            $table->json('configuration')->nullable();
            $table->string('legacy_source_key', 64)->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->unique(['legacy_source_key', 'legacy_whmcs_id'], 'billing_product_legacy_unique');
        });

        Schema::create('billing_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('billing_customers');
            $table->foreignId('product_id')->nullable()->constrained('billing_products')->nullOnDelete();
            $table->string('service_type', 48)->default('hosting');
            $table->string('domain', 253)->nullable()->index();
            $table->string('username', 120)->nullable();
            $table->string('status', 32)->default('pending');
            $table->decimal('recurring_amount', 20, 8)->nullable();
            $table->string('currency_code', 3)->nullable();
            $table->string('billing_cycle', 32)->nullable();
            $table->date('registration_date')->nullable();
            $table->date('next_due_date')->nullable();
            $table->date('termination_date')->nullable();
            $table->json('service_metadata')->nullable();
            $table->string('legacy_source_key', 64)->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->unique(['legacy_source_key', 'legacy_whmcs_id'], 'billing_service_legacy_unique');
            $table->index(['customer_id', 'status']);
        });

        Schema::create('billing_domains', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('billing_customers');
            $table->string('domain', 253)->index();
            $table->string('registrar', 120)->nullable();
            $table->string('status', 32)->default('pending');
            $table->date('registration_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->date('next_due_date')->nullable();
            $table->json('nameservers')->nullable();
            $table->json('domain_metadata')->nullable();
            $table->string('legacy_source_key', 64)->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->unique(['legacy_source_key', 'legacy_whmcs_id'], 'billing_domain_legacy_unique');
        });

        Schema::create('billing_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('billing_customers');
            $table->string('status', 32)->default('pending');
            $table->decimal('total', 20, 8)->default(0);
            $table->string('currency_code', 3)->nullable();
            $table->json('order_data')->nullable();
            $table->string('legacy_source_key', 64)->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamp('legacy_created_at')->nullable();
            $table->timestamps();
            $table->unique(['legacy_source_key', 'legacy_whmcs_id'], 'billing_order_legacy_unique');
        });

        Schema::create('billing_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('billing_customers');
            $table->string('invoice_number', 80)->index();
            $table->string('status', 32)->default('unpaid');
            $table->string('currency_code', 3);
            $table->decimal('subtotal', 20, 8)->default(0);
            $table->decimal('tax', 20, 8)->default(0);
            $table->decimal('total', 20, 8)->default(0);
            $table->decimal('balance', 20, 8)->default(0);
            $table->date('issued_at')->nullable();
            $table->date('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('legacy_snapshot')->nullable();
            $table->string('legacy_source_key', 64)->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->unique(['legacy_source_key', 'legacy_whmcs_id'], 'billing_invoice_legacy_unique');
            $table->index(['customer_id', 'status']);
        });

        Schema::create('billing_invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('billing_invoices');
            $table->string('description', 500);
            $table->decimal('amount', 20, 8)->default(0);
            $table->decimal('taxed_amount', 20, 8)->nullable();
            $table->json('legacy_snapshot')->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->index(['invoice_id']);
        });

        Schema::create('billing_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('billing_customers');
            $table->string('gateway', 80)->nullable();
            $table->string('transaction_id', 190)->nullable()->index();
            $table->string('status', 32)->default('historical_import');
            $table->decimal('amount', 20, 8);
            $table->decimal('fees', 20, 8)->default(0);
            $table->string('currency_code', 3);
            $table->timestamp('paid_at')->nullable();
            $table->json('legacy_snapshot')->nullable();
            $table->string('legacy_source_key', 64)->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->unique(['legacy_source_key', 'legacy_whmcs_id'], 'billing_payment_legacy_unique');
        });

        Schema::create('billing_payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('billing_payments');
            $table->foreignId('invoice_id')->constrained('billing_invoices');
            $table->decimal('allocated_amount', 20, 8);
            $table->timestamps();
            $table->unique(['payment_id', 'invoice_id'], 'billing_payment_invoice_unique');
        });

        Schema::create('billing_credit_ledger', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('billing_customers');
            $table->string('entry_type', 32);
            $table->decimal('amount', 20, 8);
            $table->string('currency_code', 3);
            $table->string('reference', 190)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->json('legacy_snapshot')->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'currency_code']);
        });

        Schema::create('billing_support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('billing_customers');
            $table->string('department', 120)->nullable();
            $table->string('subject', 255);
            $table->string('status', 32)->default('open');
            $table->string('priority', 24)->default('medium');
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->json('legacy_snapshot')->nullable();
            $table->string('legacy_source_key', 64)->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->unique(['legacy_source_key', 'legacy_whmcs_id'], 'billing_ticket_legacy_unique');
        });

        Schema::create('billing_support_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('billing_support_tickets');
            $table->string('author_type', 24);
            $table->unsignedBigInteger('legacy_author_id')->nullable();
            $table->longText('message');
            $table->timestamp('sent_at')->nullable();
            $table->json('legacy_snapshot')->nullable();
            $table->unsignedBigInteger('legacy_whmcs_id')->nullable();
            $table->timestamps();
            $table->index(['ticket_id', 'sent_at']);
        });

        Schema::create('billing_migration_attachments', function (Blueprint $table): void {
            $table->id();
            $table->string('source_table', 120);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('original_path', 500);
            $table->string('stored_path', 500)->nullable();
            $table->char('sha256', 64)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamps();
            $table->index(['source_table', 'source_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'billing_migration_attachments', 'billing_support_replies',
            'billing_support_tickets', 'billing_credit_ledger',
            'billing_payment_allocations', 'billing_payments',
            'billing_invoice_items', 'billing_invoices', 'billing_orders',
            'billing_domains', 'billing_services', 'billing_products',
            'migration_row_errors', 'legacy_id_maps', 'migration_batches',
            'migration_sources', 'billing_customers',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};