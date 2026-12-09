<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · ResellNom</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <style>
        body{min-height:100vh;background:radial-gradient(circle at 15% 10%,#e6edff 0,transparent 34%),var(--bg);display:grid;place-items:center;padding:24px}
        .login-wrap{width:min(100%,440px)}.login-brand{display:flex;justify-content:center;align-items:center;gap:11px;margin-bottom:26px;color:var(--text);font-size:25px;font-weight:850;letter-spacing:-1px}.login-brand .brand-mark{width:42px;height:42px}
        .login-card{background:var(--surface);border:1px solid var(--border);border-radius:20px;padding:clamp(24px,6vw,38px);box-shadow:var(--shadow)}
        .login-card h1{font-size:25px;letter-spacing:-.8px;margin:0 0 6px}.login-sub{color:var(--muted);font-size:13px;margin:0 0 26px}
        .field{display:grid;gap:7px;margin:17px 0}.field label{font-size:12px;font-weight:700}.field input{width:100%;height:48px;border:1px solid var(--border);border-radius:9px;padding:0 13px;background:var(--surface);color:var(--text);font:inherit;outline:none}.field input:focus{border-color:var(--primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--primary) 14%,transparent)}
        .password-wrap{position:relative}.password-wrap input{padding-right:74px}.show-pass{position:absolute;right:10px;top:50%;transform:translateY(-50%);border:0;background:none;color:var(--primary);font-weight:700;cursor:pointer}
        .login-submit{width:100%;height:48px;margin-top:10px;border:0;border-radius:9px;background:linear-gradient(110deg,#315efb,#12a879);color:#fff;font:inherit;font-weight:800;cursor:pointer}.login-submit:hover{filter:brightness(1.04)}
        .login-error{padding:11px 13px;border-radius:9px;background:#fff0ef;color:#a52b26;font-size:12px;margin-bottom:15px}.login-foot{text-align:center;color:var(--muted);font-size:11px;margin:20px 0 0}.forgot{display:block;text-align:right;font-size:11px;color:var(--primary);text-decoration:none;font-weight:700}
        @media(prefers-color-scheme:dark){body{background:radial-gradient(circle at 15% 10%,#1d3156 0,transparent 36%),var(--bg)}}
    </style>
</head>
<body>
<main class="login-wrap">
    <a class="login-brand" href="{{ route('login') }}"><span class="brand-mark">R</span><span>Resell<span style="color:var(--primary)">Nom</span></span></a>
    <section class="login-card">
        <h1>{{ session('two_factor_required') ? 'Two-step verification' : (session()->has('whmcs_login_api_state') ? 'Verify your identity' : 'Welcome back') }}</h1>
        <p class="login-sub">{{ session()->has('whmcs_login_api_state') ? 'Enter the verification code from your WHMCS two-factor authentication method.' : 'Sign in to manage your hosting, domains, invoices and support.' }}</p>
        @if ($errors->any())<div class="login-error" role="alert">{{ $errors->first() }}</div>@endif
        @if (session()->has('whmcs_login_api_state'))
            <form method="POST" action="{{ route('login.verify') }}">
                @csrf
                <div class="field"><label for="key">Verification code</label><input id="key" name="key" type="text" inputmode="numeric" autocomplete="one-time-code" required autofocus maxlength="128"></div>
                <button class="login-submit" type="submit">Verify and sign in</button>
            </form>
        @else
            <form method="POST" action="{{ route('login.authenticate') }}">
                @csrf
                <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
                <div class="field"><label for="password">Password</label><div class="password-wrap"><input id="password" name="password" type="password" autocomplete="current-password" required><button class="show-pass" type="button" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'Show':'Hide'">Show</button></div></div>
                <a class="forgot" href="{{ rtrim(config('whmcs.base_url'), '/') }}/pwreset.php">Forgot password?</a>
                <button class="login-submit" type="submit">Sign in to ResellNom</button>
            </form>
        @endif
    </section>
    <p class="login-foot">Secure customer access · Powered by WHMCS</p>
</main>
</body>
</html>
