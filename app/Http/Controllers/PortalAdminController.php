<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

final class PortalAdminController
{
    public function login(): View { return view('admin.login'); }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate(['password'=>['required','string','max:200']]);
        $configured = (string) config('whmcs.admin_password');
        abort_if(strlen($configured) < 16, 503, 'Set PORTAL_ADMIN_PASSWORD to a strong value before using admin settings.');
        if (!hash_equals($configured, $data['password'])) {
            return back()->withErrors(['password'=>'Invalid admin password.'])->withInput();
        }
        $request->session()->regenerate();
        $request->session()->put('portal_admin', true);
        return redirect()->route('admin.settings');
    }

    public function settings(): View
    {
        return view('admin.settings', ['settings'=>$this->readSettings()]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_discount_url'=>['nullable','url','max:500'],
            'support_department_id'=>['nullable','integer','min:1'],
            'default_payment_method'=>['nullable','regex:/^[a-zA-Z0-9_]{1,64}$/'],
        ]);
        foreach (['student_discount_url'] as $key) {
            if (!empty($data[$key]) && parse_url($data[$key], PHP_URL_SCHEME) !== 'https') {
                return back()->withErrors([$key=>'Only HTTPS URLs are allowed.']);
            }
        }
        $path = storage_path('app/portal-settings.enc');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)));
        return back()->with('status','Portal settings saved.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('portal_admin');
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }

    private function readSettings(): array
    {
        $path = storage_path('app/portal-settings.enc');
        if (!File::exists($path)) return [];
        try { return json_decode(Crypt::decryptString(File::get($path)), true, 512, JSON_THROW_ON_ERROR) ?: []; }
        catch (\Throwable) { return []; }
    }
}
