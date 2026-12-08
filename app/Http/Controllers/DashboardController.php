<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WHMCS\ClientDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController
{
    public function __invoke(Request $request, ClientDashboardService $dashboard): View
    {
        $clientId = (int) $request->session()->get('whmcs_client_id');
        $data = $dashboard->overview($clientId);

        return view('dashboard.index', array_merge($data, [
            'portalName' => config('app.name'),
            'clientId' => $clientId,
            'whmcsHost' => parse_url((string) config('whmcs.base_url'), PHP_URL_HOST),
        ]));
    }
}
