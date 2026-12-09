<!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#f4f7fb">
<title>@yield('title','Admin') · ResellNom</title><link rel="icon" href="{{ asset('images/resellnom-mark.svg') }}"><link rel="stylesheet" href="{{ asset('css/portal.css') }}"><link rel="stylesheet" href="{{ asset('css/admin.css') }}"><script defer src="{{ asset('js/theme.js') }}"></script>
</head>
<body><div class="admin-wrap">
<header class="admin-top"><a href="{{ route('admin.settings') }}" aria-label="ResellNom admin home"><img src="{{ asset('images/resellnom-logo.svg') }}" alt="ResellNom"></a><div class="admin-top-actions"><span class="admin-muted"><span class="admin-status-dot" style="color:var(--success)"></span>Secure admin session</span><button class="admin-btn secondary" type="button" data-theme-toggle aria-label="Toggle colour theme">◐ Theme</button><form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="admin-btn secondary" type="submit">Sign out</button></form></div></header>
<main class="admin-main">@if(session('status'))<div class="admin-status" role="status"><span>✓</span>{{ session('status') }}</div>@endif@if($errors->any())<div class="admin-error" role="alert"><span>!</span>{{ $errors->first() }}</div>@endif@yield('content')</main>
</div></body></html>