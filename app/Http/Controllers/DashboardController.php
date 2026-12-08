<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController
{
    public function __invoke(Request $request): View
    {
        // Customer authentication and WHMCS SSO are intentionally not faked.
        // This initial screen is a safe project shell until the WHMCS
        // authentication/SSO exchange is implemented and verified.
        return view('dashboard.index', [
            'portalName' => config('app.name'),
            'whmcsConfigured' => filled(config('whmcs.identifier'))
                && filled(config('whmcs.secret')),
        ]);
    }
}
