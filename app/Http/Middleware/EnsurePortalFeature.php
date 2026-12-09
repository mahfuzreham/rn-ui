<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePortalFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $settings=[];
        $path=storage_path('app/portal-settings.enc');
        if(File::exists($path)){
            try{$decoded=json_decode(Crypt::decryptString(File::get($path)),true,512,JSON_THROW_ON_ERROR);if(is_array($decoded))$settings=$decoded;}
            catch(\Throwable){abort(503,'Portal settings could not be decrypted. Check APP_KEY and restore the matching encrypted backup.');}
        }
        $features=$settings['features']??[];
        View::share('portalFeatures',array_merge([
            'dashboard'=>true,'services'=>true,'domains'=>true,'invoices'=>true,'support'=>true,'orders'=>true,'student_discount'=>true,'promotions'=>true,
        ],$features));
        $promos=$settings['promotions']??[];
        $active=array_values(array_filter($promos,static fn($p)=>($p['status']??'')==='active' && (empty($p['expires_at']) || $p['expires_at']>=now()->toDateString())));
        View::share('portalPromotions',$active);
        abort_unless(($features[$feature]??true)===true,404);
        return $next($request);
    }
}