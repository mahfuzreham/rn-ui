<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
  Schema::create('billing_wallet_deposit_requests',function(Blueprint $t){$t->id();$t->foreignId('customer_id')->constrained('billing_customers')->cascadeOnDelete();$t->decimal('amount',20,8);$t->string('currency_code',3);$t->string('gateway',40);$t->string('transaction_reference',190)->unique();$t->string('status',24)->default('pending');$t->text('admin_note')->nullable();$t->timestamp('reviewed_at')->nullable();$t->unsignedBigInteger('reviewed_by')->nullable();$t->timestamps();$t->index(['customer_id','status']);});
  Schema::create('billing_affiliates',function(Blueprint $t){$t->id();$t->foreignId('customer_id')->unique()->constrained('billing_customers')->cascadeOnDelete();$t->string('referral_code',20)->unique();$t->string('status',24)->default('pending');$t->timestamps();});
  Schema::create('billing_affiliate_referrals',function(Blueprint $t){$t->id();$t->foreignId('affiliate_id')->constrained('billing_affiliates')->cascadeOnDelete();$t->foreignId('referred_customer_id')->unique()->constrained('billing_customers')->cascadeOnDelete();$t->string('referral_code',20);$t->timestamp('attributed_at')->nullable();$t->timestamps();});
  Schema::create('billing_affiliate_commissions',function(Blueprint $t){$t->id();$t->foreignId('affiliate_id')->constrained('billing_affiliates')->cascadeOnDelete();$t->foreignId('referred_customer_id')->constrained('billing_customers')->cascadeOnDelete();$t->unsignedBigInteger('invoice_id')->nullable();$t->decimal('commission_rate',6,3);$t->decimal('amount',20,8);$t->string('currency_code',3);$t->string('status',24)->default('pending');$t->timestamp('available_at')->nullable();$t->timestamps();$t->unique(['affiliate_id','invoice_id']);});
  Schema::create('billing_affiliate_withdrawals',function(Blueprint $t){$t->id();$t->foreignId('affiliate_id')->constrained('billing_affiliates')->cascadeOnDelete();$t->decimal('amount',20,8);$t->string('currency_code',3);$t->string('payout_method',40);$t->text('payout_details_encrypted');$t->string('status',24)->default('pending');$t->string('transfer_reference',190)->nullable();$t->timestamp('reviewed_at')->nullable();$t->timestamps();$t->index(['affiliate_id','status']);});
 }
 public function down(): void {foreach(['billing_affiliate_withdrawals','billing_affiliate_commissions','billing_affiliate_referrals','billing_affiliates','billing_wallet_deposit_requests'] as $t) Schema::dropIfExists($t);}
};