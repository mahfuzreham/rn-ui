<!doctype html>
<html lang="en" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#f4f7fb"><title>Secure Admin Login · ResellNom</title><link rel="icon" href="{{ asset('images/resellnom-mark.svg') }}"><link rel="stylesheet" href="{{ asset('css/portal.css') }}"><link rel="stylesheet" href="{{ asset('css/admin.css') }}"><script defer src="{{ asset('js/theme.js') }}"></script></head>
<body><main class="admin-login-page"><section class="admin-login-card">
<a class="admin-login-brand" href="{{ url('/') }}"><img src="{{ asset('images/resellnom-logo.svg') }}" alt="ResellNom"></a>
<div class="admin-login-icon" aria-hidden="true">♙</div><span class="admin-login-label">RESTRICTED ADMIN AREA</span><h1>Welcome back</h1><p>Sign in to manage your ResellNom customer portal and billing integration.</p>
@if($errors->any())<div class="admin-error" role="alert">{{ $errors->first() }}</div>@endif
<form class="admin-form" method="POST" action="{{ route('admin.authenticate') }}">@csrf
<label for="admin-password">Admin password<input id="admin-password" type="password" name="password" required maxlength="200" autocomplete="current-password" autofocus placeholder="Enter your admin password"></label>
<button type="submit">Unlock admin dashboard <span aria-hidden="true">→</span></button></form>
<div class="admin-login-foot"> <span class="admin-status-dot" style="color:var(--success)"></span>Protected session · HTTPS required</div>
</section></main></body></html>