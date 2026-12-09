<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#20285f">
    <title>@yield('title', 'Dashboard') · ResellNom</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/resellnom-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <script defer src="{{ asset('js/theme.js') }}"></script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}" aria-label="ResellNom home">
            <img src="{{ asset('images/resellnom-mark.svg') }}" alt="" class="brand-symbol">
            <span class="brand-word">resell<span>nom</span></span>
        </a>
        <div class="nav-label">MENU</div>
        <nav class="nav-menu" aria-label="Main navigation">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">⌂</span><span>Overview</span></a>
            <a class="nav-link {{ request()->routeIs('services') ? 'active' : '' }}" href="{{ route('services') }}"><span class="nav-icon">▤</span><span>Services</span></a>
            <a class="nav-link {{ request()->routeIs('domains') ? 'active' : '' }}" href="{{ route('domains') }}"><span class="nav-icon">◎</span><span>Domains</span></a>
            <div class="nav-label nav-section-label">BILLING</div>
            <a class="nav-link {{ request()->routeIs('invoices') ? 'active' : '' }}" href="{{ route('invoices') }}"><span class="nav-icon">▧</span><span>My invoices</span></a>
            <div class="nav-label nav-section-label">SUPPORT</div>
            <a class="nav-link {{ request()->routeIs('support.*') || request()->routeIs('tickets.*') ? 'active' : '' }}" href="{{ route('support.index') }}"><span class="nav-icon">◌</span><span>Support</span></a>
            <a class="nav-link {{ request()->routeIs('orders') ? 'active' : '' }}" href="{{ route('orders') }}"><span class="nav-icon">＋</span><span>Order services</span></a>
            <a class="nav-link {{ request()->routeIs('student-discount') ? 'active' : '' }}" href="{{ route('student-discount') }}"><span class="nav-icon">◇</span><span>Student discount</span></a>
        </nav>
        <div class="sidebar-help">
            <div class="help-icon">?</div>
            <strong>Need a hand?</strong>
            <p>Our team is ready to help with your services.</p>
            <a href="{{ route('tickets.create') }}">Contact support <span>→</span></a>
        </div>
        <div class="sidebar-footer">
            <div class="account-avatar">{{ strtoupper(substr((string) session('whmcs_client_id', 'RN'), 0, 2)) }}</div>
            <div class="account-meta"><strong>My account</strong><small>Account #{{ session('whmcs_client_id') }}</small></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="signout-button" type="submit" aria-label="Sign out">↗</button></form>
        </div>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <button class="icon-button mobile-menu" type="button" aria-label="Open menu" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
            <div class="breadcrumb"><span class="breadcrumb-root">Customer portal</span><span class="breadcrumb-divider">/</span>@yield('breadcrumb', 'Overview')</div>
            <div class="top-actions">
                <span class="secure-label"><i></i> Secure account</span>
                <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" title="Switch to dark mode"><span class="theme-toggle-icon" aria-hidden="true">☾</span><span>Dark mode</span></button>
            </div>
        </header>
        <section class="page-content">
            @if (session('status'))<div class="notice"><strong>All set</strong><span>{{ session('status') }}</span></div>@endif
            @if ($errors->any())<div class="notice notice-error"><strong>Please review your input</strong><span>{{ $errors->first() }}</span></div>@endif
            @yield('content')
        </section>
        <footer class="portal-footer"><span>© {{ date('Y') }} ResellNom</span><span>Hosting made simpler.</span></footer>
    </main>
</div>
</body>
</html>
