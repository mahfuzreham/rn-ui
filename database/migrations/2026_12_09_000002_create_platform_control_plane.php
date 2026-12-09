<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_admins', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email')->unique();
            $table->string('password');
            $table->string('status', 20)->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('label', 120);
            $table->json('permissions');
            $table->timestamps();
        });

        Schema::create('platform_admin_role', function (Blueprint $table): void {
            $table->foreignId('admin_id')->constrained('platform_admins')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('platform_roles')->cascadeOnDelete();
            $table->primary(['admin_id', 'role_id']);
        });

        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('setting_key', 120)->unique();
            $table->longText('setting_value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();
        });

        Schema::create('platform_modules', function (Blueprint $table): void {
            $table->id();
            $table->string('module_key', 100)->unique();
            $table->string('name', 150);
            $table->string('version', 40)->default('1.0.0');
            $table->string('type', 40);
            $table->string('provider', 150)->nullable();
            $table->string('status', 20)->default('inactive');
            $table->json('capabilities')->nullable();
            $table->json('configuration')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_payment_gateways', function (Blueprint $table): void {
            $table->id();
            $table->string('gateway_key', 100)->unique();
            $table->string('display_name', 150);
            $table->string('driver', 100);
            $table->boolean('enabled')->default(false);
            $table->boolean('test_mode')->default(true);
            $table->longText('credentials_encrypted')->nullable();
            $table->json('supported_currencies')->nullable();
            $table->json('capabilities')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_mail_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('mailer', 40)->default('smtp');
            $table->string('host')->nullable();
            $table->unsignedInteger('port')->default(587);
            $table->string('encryption', 20)->nullable();
            $table->string('username')->nullable();
            $table->longText('password_encrypted')->nullable();
            $table->string('from_address')->nullable();
            $table->string('from_name', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('platform_hosting_panels', function (Blueprint $table): void {
            $table->id();
            $table->string('panel_key', 100)->unique();
            $table->string('display_name', 150);
            $table->string('driver', 100);
            $table->string('base_url')->nullable();
            $table->boolean('enabled')->default(false);
            $table->longText('credentials_encrypted')->nullable();
            $table->json('capabilities')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_domain_registrars', function (Blueprint $table): void {
            $table->id();
            $table->string('registrar_key', 100)->unique();
            $table->string('display_name', 150);
            $table->string('driver', 100);
            $table->boolean('enabled')->default(false);
            $table->longText('credentials_encrypted')->nullable();
            $table->json('capabilities')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'platform_domain_registrars', 'platform_hosting_panels',
            'platform_mail_settings', 'platform_payment_gateways',
            'platform_modules', 'platform_settings',
            'platform_admin_role', 'platform_roles', 'platform_admins',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};