<?php

declare(strict_types=1);

namespace App\\Http\\Controllers;

use App\\Services\\WHMCS\\WHMCSClient;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Crypt;
use Illuminate\\Support\\Facades\\File;
use Illuminate\\View\\View;

final class PortalActionController
{
    public function __construct(private readonly WHMCSClient $whmcs) {}

    public function orders(): View
    {
        $data = $this->whmcs->call('GetProducts');

        $paymentMethods = [];
        try {
            $paymentData = $this->whmcs->call('GetPaymentMethods');
            $availableMethods = $paymentData['paymentmethods']['paymentmethod'] ?? [];
            if (isset($availableMethods['module'])) {
                $availableMethods = [$availableMethods];
            }
            foreach (is_array($availableMethods) ? $availableMethods : [] as $method) {
                if (!is_array($method)) {
                    continue;
                }
                $module = trim((string) ($method['module'] ?? ''));
                if ($module === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $module)) {
                    continue;
                }
                $paymentMethods[$module] = trim((string) ($method['displayname'] ?? $method['name'] ?? $module)) ?: $module;
            }
        } catch (\\Throwable $exception) {
            report($exception);
        }

        $products = $data['products']['product'] ?? [];
        if (isset($products['pid'])) {
            $products = [$products];
        }
        $products = is_array($products) ? array_values(array_filter($products, 'is_array')) : [];

        $groups = $data['product_groups']['product_group'] ?? [];
        if (isset($groups['gid'])) {
            $groups = [$groups];
        }
        $groupNames = [];
        foreach (is_array($groups) ? $groups : [] as $group) {
            if (!is_array($group)) {
                continue;
            }
            $gid = (string) ($group['gid'] ?? '');
            if ($gid !== '') {
                $groupNames[$gid] = trim((string) ($group['name'] ?? '')) ?: 'Other Services';
            }
        }

        $grouped = [];
        foreach ($products as $product) {
            $gid = (string) ($product['gid'] ?? '0');
            $name = $groupNames[$gid] ?? 'Other Services';
            $key = $gid !== '0' ? $gid : 'other';
            if (!isset($grouped[$key])) {
                $grouped[$key] = ['id' => 'category-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $key), 'name' => $name, 'products' => []];
            }
            $grouped[$key]['products'][] = $product;
        }

        return view('portal.orders', [
            'products' => $products,
            'productCategories' => array_values($grouped),
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pid'=>['required','integer','min:1'],
            'billingcycle'=>['required','in:monthly,quarterly,semiannually,annually,biennially,triennially'],
            'paymentmethod'=>['required','string','max:64','regex:/^[a-zA-Z0-9_]+$/'],
            'domain'=>['nullable','string','max:253'],
        ]);
        $methods = $this->whmcs->call('GetPaymentMethods');
        $available = $methods['paymentmethods']['paymentmethod'] ?? [];
        if (isset($available['module'])) $available = [$available];
        $modules = array_map(static fn(array $item): string => (string)($item['module'] ?? ''), is_array($available) ? array_filter($available, 'is_array') : []);
        abort_unless(in_array($data['paymentmethod'], $modules, true), 422, 'Selected payment method is not available.');
        $payload = ['clientid'=>(int)$request->session()->get('whmcs_client_id'),'pid'=>(int)$data['pid'],'billingcycle'=>$data['billingcycle'],'paymentmethod'=>$data['paymentmethod']];
        if (!empty($data['domain'])) $payload['domain'] = $data['domain'];
        $result = $this->whmcs->call('AddOrder', $payload);
        $invoiceId = (int)($result['invoiceid'] ?? 0);
        if ($invoiceId < 1) return redirect()->route('dashboard')->with('status','Order submitted. Check your WHMCS account for its invoice.');
        return redirect()->route('invoices.pay', ['invoice'=>$invoiceId]);
    }

    public function payInvoice(Request $request, int $invoice): RedirectResponse
    {
        abort_unless($invoice > 0, 404);

        $data = $this->whmcs->call('GetInvoice', ['invoiceid' => $invoice]);

        // WHMCS GetInvoice commonly returns invoice fields at the top level;
        // retain compatibility with installations that wrap them in "invoice".
        $record = $data['invoice'] ?? $data;
        abort_unless(is_array($record), 404);

        $sessionClientId = (int) $request->session()->get('whmcs_client_id');
        $invoiceClientId = (int) ($record['userid'] ?? 0);

        // Never redirect to a payment page unless ownership is positively verified.
        abort_unless($sessionClientId > 0 && $invoiceClientId > 0 && $invoiceClientId === $sessionClientId, 404);
        abort_unless(strtolower((string) ($record['status'] ?? '')) !== 'paid', 409, 'Invoice is already paid.');

        return redirect()->away(rtrim(config('whmcs.base_url'), '/') . '/viewinvoice.php?id=' . $invoice);
    }

    public function tickets(): View
    {
        $settings = $this->storedSettings();
        return view('portal.tickets', ['departmentId'=>$settings['support_department_id'] ?? config('whmcs.support_department_id')]);
    }

    public function openTicket(Request $request): RedirectResponse
    {
        $data = $request->validate(['deptid'=>['required','integer','min:1'],'subject'=>['required','string','max:200'],'message'=>['required','string','max:10000'],'priority'=>['required','in:Low,Medium,High']]);
        $result = $this->whmcs->call('OpenTicket', ['clientid'=>(int)$request->session()->get('whmcs_client_id'),'deptid'=>$data['deptid'],'subject'=>$data['subject'],'message'=>$data['message'],'priority'=>$data['priority'],'markdown'=>false]);
        return redirect()->route('dashboard')->with('status','Support ticket submitted. Ticket ID: '.($result['tid'] ?? $result['id'] ?? 'created'));
    }

    public function showTicket(Request $request, int $ticket): View
    {
        $data = $this->whmcs->call('GetTicket', ['ticketid'=>$ticket]);
        $record = $data['ticket'] ?? [];
        abort_unless((int)($record['userid'] ?? 0) === (int)$request->session()->get('whmcs_client_id'), 404);
        return view('portal.ticket-detail', ['ticket'=>$record,'ticketId'=>$ticket]);
    }

    public function replyTicket(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate(['message'=>['required','string','max:10000']]);
        $record = $this->whmcs->call('GetTicket', ['ticketid'=>$ticket]);
        abort_unless((int)($record['ticket']['userid'] ?? 0) === (int)$request->session()->get('whmcs_client_id'), 404);
        $this->whmcs->call('AddTicketReply', ['ticketid'=>$ticket,'message'=>$data['message'],'markdown'=>false]);
        return back()->with('status','Reply sent successfully.');
    }

    public function studentDiscount(): View
    {
        $settings = $this->storedSettings();
        return view('portal.student-discount', ['addonUrl'=>$settings['student_discount_url'] ?? config('whmcs.student_discount_url')]);
    }

    private function storedSettings(): array
    {
        $path = storage_path('app/portal-settings.enc');
        if (!File::exists($path)) return [];
        try { return json_decode(Crypt::decryptString(File::get($path)), true, 512, JSON_THROW_ON_ERROR) ?: []; }
        catch (\\Throwable) { return []; }
    }
}
