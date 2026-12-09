<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = (int) $request->session()->get('platform_admin_id', 0);
        if ($id < 1) return redirect()->route('admin.login');

        $last = (int) $request->session()->get('platform_admin_last_activity', 0);
        if ($last > 0 && now()->timestamp - $last > 1800) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login')->withErrors(['email' => 'Admin session expired. Sign in again.']);
        }

        $request->session()->put('platform_admin_last_activity', now()->timestamp);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'same-origin');
        return $response;
    }
}