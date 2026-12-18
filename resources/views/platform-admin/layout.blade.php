<!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#ffffff">
<title>@yield('title','Admin') · ResellNom</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('images/resellnom-mark.svg') }}">
<link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=20261218-admin">
<link rel="stylesheet" href="{{ asset('css/portal-refresh.css') }}?v=20261218-ui">
<script defer src="{{ asset('js/theme.js') }}?v=20261218-ui"></script>
</head>
<body>
<main class="rn-admin-shell">
<header class="rn-admin-header">
<div style="display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap">
<a class="rn-admin-brand" href="{{ route('admin.dashboard') }}">RESELLNOM <span style="color:var(--cyan)">/</span> CONTROL PANEL</a>
<nav class="rn-admin-nav" aria-label="Admin navigation">
<a class="{{ request()->routeIs('admin.dashboard')?'active':'' }}" href="{{ route('admin.dashboard') }}">Dashboard</a>
<a class="{{ request()->routeIs('admin.modules')?'active':'' }}" href="{{ route('admin.modules') }}">Modules</a>
<a class="{{ request()->routeIs('admin.products*')?'active':'' }}" href="{{ route('admin.products') }}">Products</a>
<a class="{{ request()->routeIs('admin.orders*')?'active':'' }}" href="{{ route('admin.orders') }}">Orders</a>
<a class="{{ request()->routeIs('admin.customer-modules*')?'active':'' }}" href="{{ route('admin.customer-modules') }}">Customer Modules</a>
<a class="{{ request()->routeIs('admin.services*')?'active':'' }}" href="{{ route('admin.services') }}">Services</a>
<a class="{{ request()->routeIs('admin.integrations*')?'active':'' }}" href="{{ route('admin.integrations') }}">Integrations</a>
<a class="{{ request()->routeIs('admin.settings*')?'active':'' }}" href="{{ route('admin.settings') }}">Settings</a>
<button class="icon-button" type="button" data-theme-toggle aria-label="Switch theme">☾</button>
<form method="POST" action="{{ route('admin.logout') }}">@csrf<button type="submit">Logout ↗</button></form>
</nav>
</div>
</header>
@if(session('status'))<div class="notice" style="margin:20px clamp(18px,4vw,48px) 0"><strong>All set</strong><span>{{ session('status') }}</span></div>@endif
@if($errors->any())<div class="notice notice-error" style="margin:20px clamp(18px,4vw,48px) 0"><strong>Please review your input</strong><span>{{ $errors->first() }}</span></div>@endif
<section class="rn-admin-content">@yield('content')</section>
<footer class="portal-footer"><span>© {{ date('Y') }} ResellNom</span><span>Secure billing administration.</span></footer>
</main>
</body></html>