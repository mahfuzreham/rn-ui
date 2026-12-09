<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

final class PortalAdminController
{
    public function login(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('portal_admin') === true) return redirect()->route('admin.settings');
        return view('admin.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate(['password'=>['required','string','max:200']]);
        $configured = (string) config('whmcs.admin_password');
        abort_if(strlen($configured) < 16, 503, 'Set a strong PORTAL_ADMIN_PASSWORD before using admin settings.');
        if (!hash_equals($configured, $data['password'])) {
            return back()->withErrors(['password'=>'Invalid admin password.']);
        }
        $request->session()->regenerate();
        $request->session()->put('portal_admin', true);
        $request->session()->put('portal_admin_last_activity', now()->timestamp);
        return redirect()->route('admin.settings');
    }

    public function settings(): View
    {
        $settings = $this->readSettings();
        return view('admin.settings', [
            'settings'=>$settings,
            'features'=>$settings['features'] ?? $this->defaultFeatures(),
            'promotions'=>$settings['promotions'] ?? [],
            'whmcsConfigured'=>!empty($settings['whmcs_identifier']) && !empty($settings['whmcs_secret']),
            'secretConfigured'=>!empty($settings['whmcs_secret']),
        ]);
    }

    public function saveIntegration(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whmcs_base_url'=>['required','url','starts_with:https://','max:255'],
            'whmcs_identifier'=>['required','string','max:255'],
            'whmcs_secret'=>['nullable','string','max:500'],
            'student_discount_url'=>['nullable','url','max:500'],
            'support_department_id'=>['nullable','integer','min:1'],
            'default_payment_method'=>['nullable','regex:/^[a-zA-Z0-9_]{1,64}$/'],
        ]);
        $host=strtolower((string)parse_url($data['whmcs_base_url'],PHP_URL_HOST));
        abort_unless($host==='my.resellnom.com',422,'Only the approved WHMCS billing host can be connected.');
        if (!empty($data['student_discount_url'])) abort_unless(parse_url($data['student_discount_url'],PHP_URL_SCHEME)==='https',422,'Student application URL must use HTTPS.');
        $settings=$this->readSettings();
        $settings['whmcs_base_url']='https://my.resellnom.com';
        $settings['whmcs_api_url']='https://my.resellnom.com/includes/api.php';
        $settings['whmcs_identifier']=$data['whmcs_identifier'];
        if (filled($data['whmcs_secret'] ?? null)) $settings['whmcs_secret']=$data['whmcs_secret'];
        $settings['student_discount_url']=$data['student_discount_url'] ?? '';
        $settings['support_department_id']=$data['support_department_id'] ?? '';
        $settings['default_payment_method']=$data['default_payment_method'] ?? '';
        $this->writeSettings($settings);
        return back()->with('status','Integration settings encrypted and saved. Run the read-only connection test next.');
    }

    public function testIntegration(): RedirectResponse
    {
        $s=$this->readSettings();
        if (empty($s['whmcs_identifier']) || empty($s['whmcs_secret'])) return back()->withErrors(['integration'=>'Save the API identifier and secret first.']);
        try {
            $response=Http::asForm()->acceptJson()->connectTimeout(8)->timeout(15)->withOptions(['verify'=>true])
                ->post('https://my.resellnom.com/includes/api.php',[
                    'identifier'=>$s['whmcs_identifier'],'secret'=>$s['whmcs_secret'],
                    'action'=>'GetCurrencies','responsetype'=>'json',
                ]);
            $data=$response->json();
            if (!$response->successful() || !is_array($data) || ($data['result'] ?? '')!=='success') {
                return back()->withErrors(['integration'=>'Connection reached the billing API, but authentication or GetCurrencies permission failed. Check API role permissions and Server B IP allowlist.']);
            }
            $s['last_whmcs_test_at']=now()->toIso8601String();
            $s['last_whmcs_test_status']='success';
            $this->writeSettings($s);
            return back()->with('status','Secure HTTPS connection successful. Read-only GetCurrencies permission verified.');
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['integration'=>'Secure connection failed. Check DNS, outbound HTTPS and the remote SSL certificate.']);
        }
    }

    public function saveFeatures(Request $request): RedirectResponse
    {
        $keys=array_keys($this->defaultFeatures());
        $data=$request->validate(['features'=>['nullable','array'], 'features.*'=>['in:1']]);
        $selected=$data['features'] ?? [];
        $features=[];
        foreach($keys as $key) $features[$key]=in_array('1',(array)($selected[$key] ?? []),true) || ($selected[$key] ?? null)==='1';
        $s=$this->readSettings();$s['features']=$features;$this->writeSettings($s);
        return back()->with('status','Portal module permissions updated.');
    }

    public function savePromotion(Request $request): RedirectResponse
    {
        $data=$request->validate([
            'promo_title'=>['required','string','max:100'],
            'promo_description'=>['required','string','max:500'],
            'promo_code'=>['nullable','string','max:40','regex:/^[A-Za-z0-9_-]*$/'],
            'promo_url'=>['nullable','url','max:500'],
            'promo_status'=>['required','in:active,draft'],
            'promo_expires_at'=>['nullable','date'],
        ]);
        if (!empty($data['promo_url'])) abort_unless(parse_url($data['promo_url'],PHP_URL_SCHEME)==='https',422,'Promotion link must use HTTPS.');
        $s=$this->readSettings();$items=$s['promotions'] ?? [];
        $items[]=['id'=>bin2hex(random_bytes(8)),'title'=>$data['promo_title'],'description'=>$data['promo_description'],'code'=>$data['promo_code'] ?? '', 'url'=>$data['promo_url'] ?? '', 'status'=>$data['promo_status'],'expires_at'=>$data['promo_expires_at'] ?? null,'created_at'=>now()->toIso8601String()];
        $s['promotions']=$items;$this->writeSettings($s);
        return back()->with('status','Promotion saved.');
    }

    public function deletePromotion(Request $request, string $promotion): RedirectResponse
    {
        abort_unless(preg_match('/^[a-f0-9]{16}$/',$promotion),404);
        $s=$this->readSettings();$s['promotions']=array_values(array_filter($s['promotions'] ?? [],static fn($p)=>($p['id'] ?? '')!==$promotion));$this->writeSettings($s);
        return back()->with('status','Promotion removed.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }

    private function defaultFeatures(): array
    {
        return ['dashboard'=>true,'services'=>true,'domains'=>true,'invoices'=>true,'support'=>true,'orders'=>true,'student_discount'=>true,'promotions'=>true];
    }

    private function readSettings(): array
    {
        $path=storage_path('app/portal-settings.enc');
        if (!File::exists($path)) return [];
        try { $data=json_decode(Crypt::decryptString(File::get($path)),true,512,JSON_THROW_ON_ERROR);return is_array($data)?$data:[]; }
        catch (Throwable) { return []; }
    }

    private function writeSettings(array $settings): void
    {
        $path = storage_path('app/portal-settings.enc');
        $directory = dirname($path);
        File::ensureDirectoryExists($directory, 0700, true);
        @chmod($directory, 0700);
        $temporary = $path.'.tmp';
        $encrypted = Crypt::encryptString(json_encode($settings, JSON_THROW_ON_ERROR));
        if (File::put($temporary, $encrypted, true) === false || !@chmod($temporary, 0600) || !@rename($temporary, $path)) {
            @unlink($temporary);
            throw new \RuntimeException('Unable to safely persist encrypted portal settings.');
        }
        @chmod($path, 0600);
    }
}
