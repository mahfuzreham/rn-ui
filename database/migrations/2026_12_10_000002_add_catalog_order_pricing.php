<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_products', function (Blueprint $table): void {
            $table->string('sku', 80)->nullable()->unique();
            $table->decimal('price', 20, 8)->default(0);
            $table->decimal('setup_fee', 20, 8)->default(0);
            $table->string('currency_code', 3)->default('BDT');
            $table->string('billing_cycle', 32)->default('monthly');
            $table->boolean('is_taxable')->default(false);
            $table->boolean('is_public')->default(true);
        });
        Schema::table('billing_orders', function (Blueprint $table): void {
            $table->string('order_number', 80)->nullable()->unique();
            $table->timestamp('approved_at')->nullable();
        });
        Schema::table('billing_services', function (Blueprint $table): void {
            $table->string('remote_id', 190)->nullable()->index();
            $table->string('panel_key', 100)->nullable();
            $table->string('registrar_key', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('billing_services', function (Blueprint $table): void {
            $table->dropColumn(['remote_id', 'panel_key', 'registrar_key']);
        });
        Schema::table('billing_orders', function (Blueprint $table): void {
            $table->dropUnique(['order_number']);
            $table->dropColumn(['order_number', 'approved_at']);
        });
        Schema::table('billing_products', function (Blueprint $table): void {
            $table->dropUnique(['sku']);
            $table->dropColumn(['sku', 'price', 'setup_fee', 'currency_code', 'billing_cycle', 'is_taxable', 'is_public']);
        });
    }
};
