<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#252d68">
    <title>Sign in · ResellNom</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/resellnom-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <style>
        body{min-height:100vh;background:#f4f7fb;display:grid;grid-template-columns:1.05fr .95fr;padding:0;color:#172044}
        .login-story{background:#252d68;color:#fff;padding:clamp(34px,7vw,100px);display:flex;flex-direction:column;justify-content:center;position:relative;overflow:hidden}
        .login-story:after{content:"";position:absolute;width:460px;height:460px;border:1px solid rgba(255,255,255,.13);border-radius:50%;right:-180px;bottom:-230px;box-shadow:0 0 0 45px rgba(255,255,255,.035),0 0 0 90px rgba(255,255,255,.025)}
        .login-brand{display:flex;align-items:center;gap:12px;text-decoration:none;margin-bottom:65px;position:relative;z-index:1}
        .login-brand img{width:43px;height:43px}.login-brand span{font:800 27px/1 Manrope,Arial,sans-serif;letter-spacing:-1.3px;color:#fff}.login-brand span em{font-style:normal;color:#00b2ed}
        .story-kicker{font-size:10px;letter-spacing:1.7px;font-weight:800;color:#7ddcff}.login-story h1{font:800 clamp(32px,4vw,53px)/1.12 Manrope,Arial,sans-serif;letter-spacing:-1.8px;max-width:520px;margin:13px 0 15px}.login-story p{font-size:14px;line-height:1.8;color:#d8e4ff;max-width:430px;margin:0}.story-foot{position:absolute;bottom:35px;font-size:10px;color:#bdc9ec}
        .login-side{display:grid;place-items:center;padding:36px 24px;background:#fff}.login-wrap{width:min(100%,410px)}.login-mobile-brand{display:none}.login-card{border:1px solid #e5ebf3;border-radius:18px;padding:clamp(24px,4vw,38px);box-shadow:0 18px 50px rgba(24,43,83,.07);background:#fff}
        .login-card h2{font:800 27px/1.2 Manrope,Arial,sans-serif;letter-spacing:-.8px;margin:0 0 7px;color:#172044}.login-sub{color:#74809a;font-size:12px;margin:0 0 26px;line-height:1.6}
        .field{display:grid;gap:7px;margin:17px 0}.field label{font-size:11px;font-weight:700;color:#263255}.field input{width:100%;height:47px;border:1px solid #dfe6ef;border-radius:9px;padding:0 13px;background:#fbfcfe;color:#172044;font:13px Arial,sans-serif;outline:none}.field input:focus{border-color:#00a9e8;box-shadow:0 0 0 3px rgba(0,169,232,.12)}
        .password-wrap{position:relative}.password-wrap input{padding-right:74px}.show-pass{position:absolute;right:10px;top:50%;transform:translateY(-50%);border:0;background:none;color:#252d68;font-size:11px;font-weight:700;cursor:pointer}
        .login-submit{width:100%;height:47px;margin-top:12px;border:0;border-radius:9px;background:#252d68;color:#fff;font-size:12px;font-weight:800;cursor:pointer}.login-submit:hover{background:#1b2459}
        .login-error{padding:11px 13px;border-radius:9px;background:#fff0ef;color:#a52b26;font-size:12px;margin-bottom:15px}.login-foot{text-align:center;color:#8490a6;font-size:10px;margin:20px 0 0}.forgot{display:block;text-align:right;font-size:11px;color:#008fc8;text-decoration:none;font-weight:700}
        @media(max-width:760px){body{display:block;background:#f4f7fb}.login-story{display:none}.login-side{min-height:100vh;padding:28px 19px;background:#f4f7fb}.login-mobile-brand{display:flex;align-items:center;gap:9px;margin:0 0 25px;text-decoration:none}.login-mobile-brand img{width:34px}.login-mobile-brand span{font:800 23px Manrope,Arial,sans-serif;color:#252d68;letter-spacing:-1px}.login-mobile-brand em{font-style:normal;color:#00a9e8}.login-card{box-shadow:0 10px 35px rgba(24,43,83,.06)}}
    </style>
</head>
<body>
<section class="login-story">
    <a class="login-brand" href="{{ route('login') }}"><img src="{{ asset('images/resellnom-mark.svg') }}" alt=""><span>resell<em>nom</em></span></a>
    <div class="story-kicker">YOUR DIGITAL WORKSPACE</div>
    <h1>Everything you need to grow online.</h1>
    <p>Manage your hosting, domains, billing and support in one simple place. Welcome to your ResellNom account.</p>
    <div class="story-foot">© {{ date('Y') }} ResellNom</div>
</section>
<main class="login-side">
    <div class="login-wrap">
        <a class="login-mobile-brand" href="{{ route('login') }}"><img src="{{ asset('images/resellnom-mark.svg') }}" alt=""><span>resell<em>nom</em></span></a>
        <section class="login-card">
            <h2>{{ session('two_factor_required') ? 'Two-step verification' : (session()->has('whmcs_login_api_state') ? 'Verify your identity' : 'Welcome back') }}</h2>
            <p class="login-sub">{{ session()->has('whmcs_login_api_state') ? 'Enter the verification code from your authenticator app.' : 'Sign in to manage your hosting, domains, invoices and support.' }}</p>
            @if ($errors->any())<div class="login-error" role="alert">{{ $errors->first() }}</div>@endif
            @if (session()->has('whmcs_login_api_state'))
                <form method="POST" action="{{ route('login.verify') }}">
                    @csrf
                    <div class="field"><label for="key">Verification code</label><input id="key" name="key" type="text" inputmode="numeric" autocomplete="one-time-code" required autofocus maxlength="128"></div>
                    <button class="login-submit" type="submit">Verify and continue</button>
                </form>
            @else
                <form method="POST" action="{{ route('login.authenticate') }}">
                    @csrf
                    <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus placeholder="you@example.com"></div>
                    <div class="field"><label for="password">Password</label><div class="password-wrap"><input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password"><button class="show-pass" type="button" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'Show':'Hide'">Show</button></div></div>
                    <a class="forgot" href="{{ rtrim(config('whmcs.base_url'), '/') }}/pwreset.php">Forgot password?</a>
                    <button class="login-submit" type="submit">Sign in to your account →</button>
                </form>
            @endif
        </section>
        <p class="login-foot">Secure access to your ResellNom account</p>
    </div>
</main>
</body>
</html>
