<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WHMCS\ClientDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PortalPageController
{
    private function accountData(Request $request, ClientDashboardService $dashboard): array
    {
        $clientId = (int) $request->session()->get('whmcs_client_id');
        return array_merge($dashboard->overview($clientId), ['clientId' => $clientId]);
    }

    public function services(Request $request, ClientDashboardService $dashboard): View
    {
        return view('portal.services', $this->accountData($request, $dashboard));
    }

    public function domains(Request $request, ClientDashboardService $dashboard): View
    {
        return view('portal.domains', $this->accountData($request, $dashboard));
    }

    public function invoices(Request $request, ClientDashboardService $dashboard): View
    {
        return view('portal.invoices', $this->accountData($request, $dashboard));
    }

    public function support(Request $request, ClientDashboardService $dashboard): View
    {
        return view('portal.support', $this->accountData($request, $dashboard));
    }
}
