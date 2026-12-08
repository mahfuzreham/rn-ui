<!doctype html>
<html lang="en" data-theme="system">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Setup Wizard · ResellNom</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <style>
        .installer-wrap{width:min(850px,calc(100% - 32px));margin:48px auto}
        .installer-head{margin-bottom:22px}.installer-head h1{font-size:28px;margin:7px 0}
        .installer-card{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:24px;margin:16px 0;box-shadow:var(--shadow)}
        .installer-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .field{display:grid;gap:6px;margin:13px 0}.field label{font-size:12px;font-weight:700}
        .field input{width:100%;border:1px solid var(--border);border-radius:9px;background:var(--bg);color:var(--text);padding:12px;font:inherit}
        .check{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);font-size:12px}
        .ok{color:var(--accent);font-weight:800}.bad{color:#dc5757;font-weight:800}
        .submit{border:0;border-radius:9px;padding:13px 18px;background:var(--primary);color:white;font-weight:800;cursor:pointer;width:100%;margin-top:12px}
        .errors{background:#dc575714;border:1px solid #dc575755;padding:12px;border-radius:9px;color:var(--text);font-size:12px}
        .hint{color:var(--muted);font-size:11px}
        @media(max-width:650px){.installer-grid{grid-template-columns:1fr}.installer-wrap{margin:24px auto}.installer-card{padding:17px}}
    </style>
</head>
<body>
<main class="installer-wrap">
    <div class="installer-head">
        <a class="brand" href="/" style="padding:0 0 16px"><span class="brand-mark">R</span><span>Resell<span class="brand-accent">Nom</span></span></a>
        <div class="eyebrow">FIRST-TIME CONFIGURATION</div>
        <h1>ResellNom Portal Installer</h1>
        <p class="muted">Connect your Laravel portal to the existing WHMCS backend. Customer accounts and billing stay in WHMCS.</p>
    </div>

    @if ($errors->any())
        <div class="errors">
            <strong>Setup needs attention</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="installer-card">
        <h2>1. Server requirements</h2>
        <p class="hint">All checks should pass before continuing.</p>
        @foreach ($checks as $name => $passed)
            <div class="check"><span>{{ $name }}</span><strong class="{{ $passed ? 'ok' : 'bad' }}">{{ $passed ? 'PASS' : 'FAIL' }}</strong></div>
        @endforeach
    </section>

    <form method="POST" action="{{ route('installer.install') }}" class="installer-card">
        @csrf
        <h2>2. WHMCS connection</h2>
        <p class="hint">Backend domain: my.resellnom.com. Use a restricted WHMCS API credential with GetCurrencies permission for the connection test.</p>
        <div class="field">
            <label for="installer_token">One-time installer token</label>
            <input id="installer_token" name="installer_token" type="password" autocomplete="off" required>
        </div>
        <div class="field">
            <label for="app_url">Laravel portal URL</label>
            <input id="app_url" name="app_url" type="url" value="{{ old('app_url', 'https://billing.resellnom.com') }}" required>
        </div>
        <div class="field">
            <label for="whmcs_base_url">WHMCS backend URL</label>
            <input id="whmcs_base_url" name="whmcs_base_url" type="url" value="{{ old('whmcs_base_url', 'https://my.resellnom.com') }}" required>
        </div>
        <div class="installer-grid">
            <div class="field">
                <label for="whmcs_identifier">WHMCS API Identifier</label>
                <input id="whmcs_identifier" name="whmcs_identifier" type="text" value="{{ old('whmcs_identifier') }}" autocomplete="off" required>
            </div>
            <div class="field">
                <label for="whmcs_secret">WHMCS API Secret</label>
                <input id="whmcs_secret" name="whmcs_secret" type="password" autocomplete="new-password" required>
            </div>
        </div>
        <p class="hint">The installer tests the API over verified HTTPS before saving credentials to the private Laravel .env file. Credentials are never sent to browser JavaScript.</p>
        <div class="field">
            <label for="whmcs_sso_secret">WHMCS ↔ Laravel SSO Shared Secret (minimum 48 characters)</label>
            <input id="whmcs_sso_secret" name="whmcs_sso_secret" type="password" autocomplete="new-password" minlength="48" required>
        </div>
        <p class="hint">Generate a random secret in Terminal with: php -r 'echo bin2hex(random_bytes(48)), PHP_EOL;'. Enter the same secret in the WHMCS hook file's $sharedSecret value. Keep it private.</p>
        <button class="submit" type="submit">Test Connection & Complete Setup</button>
    </form>
    <p class="hint" style="text-align:center">After setup, the installer locks itself. Remove the installer token command access and keep the Laravel project outside the public document root.</p>
</main>
</body>
</html>
