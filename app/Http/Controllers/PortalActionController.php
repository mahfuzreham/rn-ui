<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WHMCS\WHMCSClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

final class PortalActionController
{
    public function __construct(private readonly WHMCSClient $whmcs) {}

    public function orders(Request $request): View
    {
        $data = $this->whmcs->call('GetProducts', ['pid' => 0]);
        $groups = $data['products']['product'] ?? [];
        if (isset($groups['pid'])) $groups = [$groups];
        return view('portal.orders', ['products' => is_array($groups) ? $groups : []]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pid' => ['required','integer','min:1'],
            'billingcycle' => ['required','in:monthly,quarterly,semiannually,annually,biennially,triennially'],
            'paymentmethod' => ['required','string','max:64','regex:/^[a-zA-Z0-9_]+$/'],
            'domain' => ['nullable','string','max:253'],
        ]);
        $clientId = (int) $request->session()->get('whmcs_client_id');
        $payload = ['clientid'=>$clientId,'pid'=>(int)$validated['pid'],'billingcycle'=>$validated['billingcycle'],'paymentmethod'=>$validated['paymentmethod']];
        if (!empty($validated['domain'])) $payload['domain'] = $validated['domain'];
        $gateways = $this->whmcs->call('GetPaymentMethods');
        $available = $gateways['paymentmethods']['paymentmethod'] ?? [];
        if (isset($available['module'])) $available = [$available];
        $modules = array_map(static fn ($gateway) => (string)($gateway['module'] ?? ''), is_array($available) ? $available : []);
        abort_unless(in_array($validated['paymentmethod'], $modules, true), 422, 'Selected payment method is not available.');
        $result = $this->whmcs->call('AddOrder', $payload);
        $invoiceId = (int) ($result['invoiceid'] ?? 0);
        if ($invoiceId < 1) return back()->with('status', 'Order submitted. Check your WHMCS account for the generated invoice.');
        return redirect()->away(rtrim(config('whmcs.base_url'), '/').'/viewinvoice.php?id='.$invoiceId);
    }

    public function payInvoice(Request $request, int $invoice): RedirectResponse
    {
        abort_unless($invoice > 0, 404);
        $data = $this->whmcs->call('GetInvoice', ['invoiceid'=>$invoice]);
        $record = $data['invoice'] ?? [];
        abort_unless((int)($record['userid'] ?? 0) === (int)$request->session()->get('whmcs_client_id'), 404);
        abort_unless(strtolower((string)($record['status'] ?? '')) !== 'paid', 409, 'Invoice is already paid.');
        return redirect()->away(rtrim(config('whmcs.base_url'), '/').'/viewinvoice.php?id='.$invoice);
    }

    public function tickets(): View
    {
        return view('portal.tickets');
    }

    public function openTicket(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'deptid'=>['required','integer','min:1'],
            'subject'=>['required','string','max:200'],
            'message'=>['required','string','max:10000'],
            'priority'=>['required','in:Low,Medium,High'],
        ]);
        $result = $this->whmcs->call('OpenTicket', [
            'clientid'=>(int)$request->session()->get('whmcs_client_id'),
            'deptid'=>$data['deptid'],'subject'=>$data['subject'],'message'=>$data['message'],
            'priority'=>$data['priority'],'markdown'=>false,
        ]);
        return redirect()->route('dashboard')->with('status', 'Support ticket submitted to WHMCS. Ticket ID: '.($result['tid'] ?? $result['id'] ?? 'created'));
    }

    public function replyTicket(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate(['message'=>['required','string','max:10000']]);
        $record = $this->whmcs->call('GetTicket', ['ticketid'=>$ticket]);
        $owner = (int)($record['ticket']['userid'] ?? 0);
        abort_unless($owner === (int)$request->session()->get('whmcs_client_id'), 404);
        $this->whmcs->call('AddTicketReply', ['ticketid'=>$ticket,'message'=>$data['message'],'markdown'=>false]);
        return back()->with('status', 'Reply sent successfully.');
    }

    public function studentDiscount(): View
    {
        $settings = $this->storedSettings();
        return view('portal.student-discount', ['addonUrl'=>$settings['student_discount_url'] ?? config('whmcs.student_discount_url')]);
    }
}
