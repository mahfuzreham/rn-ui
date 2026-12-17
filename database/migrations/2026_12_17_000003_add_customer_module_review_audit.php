<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('billing_affiliates',function(Blueprint $t){$t->timestamp('reviewed_at')->nullable();$t->unsignedBigInteger('reviewed_by')->nullable();});
  Schema::table('billing_affiliate_withdrawals',function(Blueprint $t){$t->unsignedBigInteger('reviewed_by')->nullable();});
 }
 public function down(): void {
  Schema::table('billing_affiliate_withdrawals',function(Blueprint $t){$t->dropColumn('reviewed_by');});
  Schema::table('billing_affiliates',function(Blueprint $t){$t->dropColumn(['reviewed_at','reviewed_by']);});
 }
};