<?php
declare(strict_types=1);
namespace App\Services;
use Illuminate\Support\Facades\DB;
final class AffiliateCommissionService
{
 public static function recordPaidInvoice(object $invoice): void
 {
  $ref=DB::table('billing_affiliate_referrals')->where('referred_customer_id',$invoice->customer_id)->first();
  if(!$ref)return;
  $affiliate=DB::table('billing_affiliates')->where('id',$ref->affiliate_id)->where('status','active')->lockForUpdate()->first();
  if(!$affiliate)return;
  $prior=DB::table('billing_affiliate_commissions')->where('affiliate_id',$affiliate->id)->where('referred_customer_id',$invoice->customer_id)->count();
  $rate=$prior===0?50.0:10.0;
  $base=max(0,(float)$invoice->total);
  $amount=round($base*$rate/100,8);
  if($amount<=0)return;
  DB::table('billing_affiliate_commissions')->insertOrIgnore([
   'affiliate_id'=>$affiliate->id,'referred_customer_id'=>$invoice->customer_id,'invoice_id'=>$invoice->id,
   'commission_rate'=>$rate,'amount'=>$amount,'currency_code'=>$invoice->currency_code,
   'status'=>'pending','available_at'=>now()->addDays(14),'created_at'=>now(),'updated_at'=>now()
  ]);
 }
 public static function releaseMatured(): void
 {
  DB::table('billing_affiliate_commissions')->where('status','pending')->whereNotNull('available_at')->where('available_at','<=',now())->update(['status'=>'available','updated_at'=>now()]);
 }
}