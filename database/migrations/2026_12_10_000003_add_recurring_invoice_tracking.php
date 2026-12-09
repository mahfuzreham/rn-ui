<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_invoices', function (Blueprint $table): void {
            $table->foreignId('service_id')->nullable()->constrained('billing_services')->nullOnDelete();
            $table->string('billing_cycle_key', 120)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('billing_invoices', function (Blueprint $table): void {
            $table->dropForeign(['service_id']);
            $table->dropUnique(['billing_cycle_key']);
            $table->dropColumn(['service_id', 'billing_cycle_key']);
        });
    }
};
