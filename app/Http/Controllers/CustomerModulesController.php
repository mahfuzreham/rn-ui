<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class CustomerModulesController
{
    private function customer(Request $request): object
    {
        $id=(int)$request->session()->get('billing_customer_id',0);
        abort_unless($id>0,401);
        $customer=DB::table('billing_customers')->where('id',$id)->where('status','active')->first();
        abort_unless($customer,403);
        return $customer;
    }

    public function domains(Request $request): View
    {
        $customer=$this->customer($request);
        return view('customer.domains',['customer'=>$customer,'domains'=>DB::table('billing_domains')->where('customer_id',$customer->id)->orderByDesc('id')->get()]);
    }

    public function tickets(Request $request): View
    {
        $customer=$this->customer($request);
        return view('customer.tickets',['customer'=>$customer,'tickets'=>DB::table('billing_support_tickets')->where('customer_id',$customer->id)->orderByDesc('id')->get()]);
    }

    public function createTicket(Request $request): RedirectResponse
    {
        $customer=$this->customer($request);
        $data=$request->validate(['subject'=>['required','string','max:255'],'department'=>['nullable','in:General,Billing,Technical,Domains'],'priority'=>['required','in:low,medium,high'],'message'=>['required','string','min:5','max:12000']]);
        DB::transaction(function() use($customer,$data):void {
            $id=DB::table('billing_support_tickets')->insertGetId(['customer_id'=>$customer->id,'department'=>$data['department']??'General','subject'=>$data['subject'],'status'=>'open','priority'=>$data['priority'],'opened_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
            DB::table('billing_support_replies')->insert(['ticket_id'=>$id,'author_type'=>'customer','message'=>$data['message'],'sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        });
        return back()->with('status','Support ticket submitted successfully.');
    }

    public function showTicket(Request $request,int $ticket): View
    {
        $customer=$this->customer($request);
        $record=DB::table('billing_support_tickets')->where('id',$ticket)->where('customer_id',$customer->id)->first();
        abort_unless($record,404);
        return view('customer.ticket-detail',['customer'=>$customer,'ticket'=>$record,'replies'=>DB::table('billing_support_replies')->where('ticket_id',$ticket)->orderBy('sent_at')->orderBy('id')->get()]);
    }

    public function replyTicket(Request $request,int $ticket): RedirectResponse
    {
        $customer=$this->customer($request);
        $data=$request->validate(['message'=>['required','string','min:2','max:12000']]);
        $record=DB::table('billing_support_tickets')->where('id',$ticket)->where('customer_id',$customer->id)->whereNotIn('status',['closed'])->first();
        abort_unless($record,404);
        DB::table('billing_support_replies')->insert(['ticket_id'=>$ticket,'author_type'=>'customer','message'=>$data['message'],'sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        DB::table('billing_support_tickets')->where('id',$ticket)->update(['status'=>'customer_reply','updated_at'=>now()]);
        return back()->with('status','Reply sent.');
    }

    public function wallet(Request $request): View
    {
        $customer=$this->customer($request);
        $balances=DB::table('billing_credit_ledger')->where('customer_id',$customer->id)->select('currency_code',DB::raw('SUM(amount) as balance'))->groupBy('currency_code')->get();
        $entries=DB::table('billing_credit_ledger')->where('customer_id',$customer->id)->orderByDesc('occurred_at')->orderByDesc('id')->limit(100)->get();
        return view('customer.wallet',['customer'=>$customer,'balances'=>$balances,'entries'=>$entries,'deposits'=>DB::table('billing_wallet_deposit_requests')->where('customer_id',$customer->id)->orderByDesc('id')->get(),'invoices'=>DB::table('billing_invoices')->where('customer_id',$customer->id)->where('status','unpaid')->where('balance','>',0)->orderByDesc('id')->get()]);
    }

    public function deposit(Request $request): RedirectResponse
    {
        $customer=$this->customer($request);
        $data=$request->validate(['amount'=>['required','numeric','min:10','max:10000000'],'gateway'=>['required','in:bKash,Nagad,Bank,USDT'],'currency_code'=>['required','in:BDT,USD,EUR'],'transaction_reference'=>['required','string','max:190']]);
        $duplicate=DB::table('billing_wallet_deposit_requests')->where('transaction_reference',$data['transaction_reference'])->exists();
        abort_if($duplicate,422,'This transaction reference has already been submitted.');
        DB::table('billing_wallet_deposit_requests')->insert(['customer_id'=>$customer->id,'amount'=>$data['amount'],'currency_code'=>$data['currency_code'],'gateway'=>$data['gateway'],'transaction_reference'=>$data['transaction_reference'],'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
        return back()->with('status','Deposit request submitted. Wallet balance updates after admin verification.');
    }


    public function payInvoice(Request $request,int $invoiceId): RedirectResponse
    {
        $customer=$this->customer($request);
        DB::transaction(function()use($customer,$invoiceId):void {
            DB::table('billing_customers')->where('id',$customer->id)->lockForUpdate()->first();
            $invoice=DB::table('billing_invoices')->where('id',$invoiceId)->where('customer_id',$customer->id)->where('status','unpaid')->lockForUpdate()->first();
            abort_unless($invoice && (float)$invoice->balance>0,404,'Unpaid invoice not found.');
            $balance=(float)DB::table('billing_credit_ledger')->where('customer_id',$customer->id)->where('currency_code',$invoice->currency_code)->sum('amount');
            $amount=(float)$invoice->balance;
            abort_if($balance+0.00000001<$amount,422,'Insufficient wallet balance in '.$invoice->currency_code.'.');
            DB::table('billing_credit_ledger')->insert(['customer_id'=>$customer->id,'entry_type'=>'invoice_payment','amount'=>-$amount,'currency_code'=>$invoice->currency_code,'reference'=>'invoice:'.$invoice->id,'description'=>'Wallet payment for invoice '.$invoice->invoice_number,'occurred_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
            $paymentId=DB::table('billing_payments')->insertGetId(['customer_id'=>$customer->id,'gateway'=>'wallet','transaction_id'=>'WALLET-'.$invoice->id.'-'.Str::uuid(),'status'=>'completed','amount'=>$amount,'fees'=>0,'currency_code'=>$invoice->currency_code,'paid_at'=>now(),'legacy_snapshot'=>json_encode(['invoice_id'=>$invoice->id]),'created_at'=>now(),'updated_at'=>now()]);
            DB::table('billing_payment_allocations')->insert(['payment_id'=>$paymentId,'invoice_id'=>$invoice->id,'allocated_amount'=>$amount,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('billing_invoices')->where('id',$invoice->id)->update(['status'=>'paid','balance'=>0,'paid_at'=>now(),'updated_at'=>now()]);
            \App\Services\AffiliateCommissionService::recordPaidInvoice($invoice);
            if($invoice->order_id){
                $order=DB::table('billing_orders')->where('id',$invoice->order_id)->lockForUpdate()->first();
                if($order && $order->status!=='paid'){
                    DB::table('billing_orders')->where('id',$order->id)->update(['status'=>'paid','approved_at'=>now(),'updated_at'=>now()]);
                    $meta=json_decode($order->order_data??'{}',true)?:[];
                    $already=DB::table('billing_services')->where('service_metadata','like','%"order_id":'.$order->id.'%')->exists();
                    if(!$already) DB::table('billing_services')->insert(['customer_id'=>$order->customer_id,'product_id'=>$meta['product_id']??null,'service_type'=>$meta['product_type']??'hosting','status'=>'pending','domain'=>$meta['domain']??null,'recurring_amount'=>$meta['recurring_amount']??$order->total,'currency_code'=>$order->currency_code,'billing_cycle'=>$meta['billing_cycle']??null,'registration_date'=>now()->toDateString(),'next_due_date'=>match($meta['billing_cycle']??'monthly'){'one_time'=>null,'quarterly'=>now()->addMonths(3)->toDateString(),'semi_annually'=>now()->addMonths(6)->toDateString(),'annually'=>now()->addYear()->toDateString(),'biennially'=>now()->addYears(2)->toDateString(),'triennially'=>now()->addYears(3)->toDateString(),default=>now()->addMonth()->toDateString()},'service_metadata'=>json_encode(['order_id'=>$order->id,'provisioning_status'=>'awaiting_provider']),'created_at'=>now(),'updated_at'=>now()]);
                }
            }
        });
        return back()->with('status','Invoice paid successfully using your wallet.');
    }

    public function affiliate(Request $request): View
    {
        $customer=$this->customer($request);
        \App\Services\AffiliateCommissionService::releaseMatured();
        $affiliate=DB::table('billing_affiliates')->where('customer_id',$customer->id)->first();
        return view('customer.affiliate',['customer'=>$customer,'affiliate'=>$affiliate,'referrals'=>$affiliate?DB::table('billing_affiliate_referrals')->where('affiliate_id',$affiliate->id)->orderByDesc('id')->get():collect(),'commissions'=>$affiliate?DB::table('billing_affiliate_commissions')->where('affiliate_id',$affiliate->id)->orderByDesc('id')->get():collect(),'withdrawals'=>$affiliate?DB::table('billing_affiliate_withdrawals')->where('affiliate_id',$affiliate->id)->orderByDesc('id')->get():collect()]);
    }

    public function joinAffiliate(Request $request): RedirectResponse
    {
        $customer=$this->customer($request);
        $exists=DB::table('billing_affiliates')->where('customer_id',$customer->id)->exists();
        if(!$exists) DB::table('billing_affiliates')->insertOrIgnore(['customer_id'=>$customer->id,'referral_code'=>strtoupper(Str::random(10)),'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
        return back()->with('status','Affiliate application submitted. Your referral code will be active after review.');
    }

    public function withdrawAffiliate(Request $request): RedirectResponse
    {
        $customer=$this->customer($request);
        $data=$request->validate(['amount'=>['required','numeric','min:1','max:10000000'],'payout_method'=>['required','in:bKash,Nagad,Bank,USDT'],'payout_details'=>['required','string','max:500'],'currency_code'=>['required','in:BDT,USD,EUR']]);
        DB::transaction(function()use($customer,$data):void {
            DB::table('billing_customers')->where('id',$customer->id)->lockForUpdate()->first();
            $affiliate=DB::table('billing_affiliates')->where('customer_id',$customer->id)->where('status','active')->lockForUpdate()->first();
            abort_unless($affiliate,403,'Affiliate account is not active.');
            $currency=$data['currency_code'];
            $available=(float)DB::table('billing_affiliate_commissions')->where('affiliate_id',$affiliate->id)->where('currency_code',$currency)->where('status','available')->sum(DB::raw('amount - withdrawn_amount'));
            $pending=(float)DB::table('billing_affiliate_withdrawals')->where('affiliate_id',$affiliate->id)->where('currency_code',$currency)->whereIn('status',['pending','approved'])->sum('amount');
            abort_if((float)$data['amount']>$available-$pending+0.00000001,422,'Withdrawal exceeds your available commission.');
            DB::table('billing_affiliate_withdrawals')->insert(['affiliate_id'=>$affiliate->id,'amount'=>$data['amount'],'currency_code'=>$currency,'payout_method'=>$data['payout_method'],'payout_details_encrypted'=>Crypt::encryptString($data['payout_details']),'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
        });
        return back()->with('status','Withdrawal request submitted for review.');
    }}
