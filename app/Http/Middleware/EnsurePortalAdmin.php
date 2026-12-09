<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePortalAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->get('portal_admin') !== true) {
            return redirect()->route('admin.login');
        }

        $lastActivity=(int)$request->session()->get('portal_admin_last_activity',0);
        if ($lastActivity>0 && now()->timestamp-$lastActivity>1800) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login')->withErrors(['password'=>'Your admin session expired. Please sign in again.']);
        }

        $request->session()->put('portal_admin_last_activity',now()->timestamp);
        /** @var Response $response */
        $response=$next($request);
        $response->headers->set('Cache-Control','no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma','no-cache');
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('X-Frame-Options','DENY');
        $response->headers->set('Referrer-Policy','same-origin');
        $response->headers->set('Permissions-Policy','camera=(), microphone=(), geolocation=()');
        return $response;
    }
}