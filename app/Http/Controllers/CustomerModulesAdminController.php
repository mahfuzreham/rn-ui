<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

final class CustomerModulesAdminController
{
 public function index(): View {
  return view('platform-admin.customer-modules',[
   'deposits'=>DB::table('billing_wallet_deposit_requests')->join('billing_customers','billing_customers.id','=','billing_wallet_deposit_requests.customer_id')->select('billing_wallet_deposit_requests.*','billing_customers.email')->orderByDesc('billing_wallet_deposit_requests.id')->limit(100)->get(),
   'affiliates'=>DB::table('billing_affiliates')->join('billing_customers','billing_customers.id','=','billing_affiliates.customer_id')->select('billing_affiliates.*','billing_customers.email')->orderByDesc('billing_affiliates.id')->get(),
   'withdrawals'=>DB::table('billing_affiliate_withdrawals')->join('billing_affiliates','billing_affiliates.id','=','billing_affiliate_withdrawals.affiliate_id')->join('billing_customers','billing_customers.id','=','billing_affiliates.customer_id')->select('billing_affiliate_withdrawals.*','billing_customers.email')->orderByDesc('billing_affiliate_withdrawals.id')->get()->map(function($w){try{$w->payout_details=Crypt::decryptString($w->payout_details_encrypted);}catch(\Throwable $e){$w->payout_details='Unable to decrypt payout details';}return $w;}),
   'tickets'=>DB::table('billing_support_tickets')->join('billing_customers','billing_customers.id','=','billing_support_tickets.customer_id')->select('billing_support_tickets.*','billing_customers.email')->orderByDesc('billing_support_tickets.id')->get()
  ]);
 }
 public function deposit(Request $r,int $id): RedirectResponse {
  $d=$r->validate(['decision'=>['required','in:approve,reject'],'admin_note'=>['nullable','string','max:2000']]);
  DB::transaction(function()use($r,$id,$d){$x=DB::table('billing_wallet_deposit_requests')->where('id',$id)->lockForUpdate()->first();abort_unless($x&&$x->status==='pending',404);$status=$d['decision']==='approve'?'approved':'rejected';DB::table('billing_wallet_deposit_requests')->where('id',$id)->update(['status'=>$status,'admin_note'=>$d['admin_note']??null,'reviewed_at'=>now(),'reviewed_by'=>(int)$r->session()->get('platform_admin_id'),'updated_at'=>now()]);if($status==='approved')DB::table('billing_credit_ledger')->insert(['customer_id'=>$x->customer_id,'entry_type'=>'deposit','amount'=>$x->amount,'currency_code'=>$x->currency_code,'reference'=>'deposit:'.$x->id,'description'=>'Verified wallet deposit via '.$x->gateway,'occurred_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);});
  return back()->with('status','Deposit request reviewed.');
 }
 public function affiliate(Request $r,int $id): RedirectResponse {
  $d=$r->validate(['decision'=>['required','in:approve,reject,suspend']]);$s=['approve'=>'active','reject'=>'rejected','suspend'=>'suspended'][$d['decision']];DB::table('billing_affiliates')->where('id',$id)->update(['status'=>$s,'reviewed_at'=>now(),'reviewed_by'=>(int)$r->session()->get('platform_admin_id'),'updated_at'=>now()]);return back()->with('status','Affiliate status updated.');
 }
 public function withdrawal(Request $r,int $id): RedirectResponse {
  $d=$r->validate(['decision'=>['required','in:approve,reject,paid'],'transfer_reference'=>['required_if:decision,paid','nullable','string','max:190']]);
  DB::transaction(function()use($id,$d){$w=DB::table('billing_affiliate_withdrawals')->where('id',$id)->lockForUpdate()->first();abort_unless($w&&in_array($w->status,['pending','approved'],true),404);abort_if($d['decision']==='paid'&&$w->status!=='approved',409,'Approve the withdrawal before marking it paid.');$next=['approve'=>'approved','reject'=>'rejected','paid'=>'paid'][$d['decision']];DB::table('billing_affiliate_withdrawals')->where('id',$id)->update(['status'=>$next,'transfer_reference'=>$d['transfer_reference']??null,'reviewed_at'=>now(),'reviewed_by'=>(int)request()->session()->get('platform_admin_id'),'updated_at'=>now()]);if($next==='paid'){ $comm=DB::table('billing_affiliate_commissions')->where('affiliate_id',$w->affiliate_id)->where('currency_code',$w->currency_code)->where('status','available')->orderBy('id')->lockForUpdate()->get();$left=(float)$w->amount;foreach($comm as $c){if($left<=0)break;$remaining=max(0,(float)$c->amount-(float)$c->withdrawn_amount);$v=min($left,$remaining);if($v>0){$newWithdrawn=(float)$c->withdrawn_amount+$v;$newStatus=$newWithdrawn+0.00000001 >= (float)$c->amount?'paid':'available';DB::table('billing_affiliate_commissions')->where('id',$c->id)->update(['withdrawn_amount'=>$newWithdrawn,'status'=>$newStatus,'updated_at'=>now()]);$left-=$v;}}abort_if($left>0.00000001,422,'Insufficient available commission.');}});
  return back()->with('status','Withdrawal request updated.');
 }
 public function ticket(Request $r,int $id): RedirectResponse {
  $d=$r->validate(['status'=>['required','in:open,answered,customer_reply,closed'],'message'=>['nullable','string','max:12000']]);
  DB::transaction(function()use($id,$d){$t=DB::table('billing_support_tickets')->where('id',$id)->first();abort_unless($t,404);DB::table('billing_support_tickets')->where('id',$id)->update(['status'=>$d['status'],'closed_at'=>$d['status']==='closed'?now():null,'updated_at'=>now()]);if(filled($d['message']??null))DB::table('billing_support_replies')->insert(['ticket_id'=>$id,'author_type'=>'admin','message'=>$d['message'],'sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);});return back()->with('status','Ticket updated.');
 }
}