<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureWHMCSClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientId = (int) $request->session()->get('whmcs_client_id', 0);
        $authenticatedAt = (int) $request->session()->get('whmcs_authenticated_at', 0);

        if ($clientId < 1 || $authenticatedAt < 1 || (time() - $authenticatedAt) > 7200) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->away(rtrim((string) config('whmcs.base_url'), '/') . '/clientarea.php');
        }

        return $next($request);
    }
}
