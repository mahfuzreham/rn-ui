<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('billing_affiliate_commissions',function(Blueprint $t){$t->decimal('withdrawn_amount',20,8)->default(0)->after('amount');});
 }
 public function down(): void {
  Schema::table('billing_affiliate_commissions',function(Blueprint $t){$t->dropColumn('withdrawn_amount');});
 }
};