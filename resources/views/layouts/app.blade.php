<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title', 'Dashboard') · ResellNom</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/resellnom-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') . '?v=20261209' }}">
    <script defer src="{{ asset('js/theme.js') . '?v=20261209' }}"></script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}" aria-label="ResellNom home">
            <img src="{{ asset('images/resellnom-logo.svg') }}" alt="ResellNom" class="brand-logo">
        </a>
        <div class="nav-label">WORKSPACE</div>
        <nav class="nav-menu" aria-label="Main navigation">
            @if($portalFeatures['dashboard'] ?? true)<a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">⌂</span><span>Dashboard</span></a>@endif
            @if($portalFeatures['services'] ?? true)<a class="nav-link {{ request()->routeIs('services*') ? 'active' : '' }}" href="{{ route('services') }}"><span class="nav-icon">▤</span><span>My Services</span></a>@endif
            @if($portalFeatures['domains'] ?? true)<a class="nav-link {{ request()->routeIs('domains*') ? 'active' : '' }}" href="{{ route('domains') }}"><span class="nav-icon">◎</span><span>Domains</span></a>@endif
            @if($portalFeatures['invoices'] ?? true)<a class="nav-link {{ request()->routeIs('invoices*') ? 'active' : '' }}" href="{{ route('invoices') }}"><span class="nav-icon">▧</span><span>Invoices</span></a>@endif
            @if($portalFeatures['support'] ?? true)<a class="nav-link {{ request()->routeIs('support.*','tickets.*') ? 'active' : '' }}" href="{{ route('support.index') }}"><span class="nav-icon">▱</span><span>Support Tickets</span></a>@endif
            @if($portalFeatures['orders'] ?? true)<a class="nav-link {{ request()->routeIs('orders') ? 'active' : '' }}" href="{{ route('orders') }}"><span class="nav-icon">▣</span><span>Order Hosting</span></a>@endif
            @if($portalFeatures['student_discount'] ?? true)<a class="nav-link {{ request()->routeIs('student-discount') ? 'active' : '' }}" href="{{ route('student-discount') }}"><span class="nav-icon">◇</span><span>Student Discount</span></a>@endif
        </nav>
        <div class="sidebar-help">
            <div class="help-icon">♧</div>
            <strong>Help Center</strong>
            <p>Get support, guides and answers.</p>
            <a href="{{ route('tickets.create') }}">Contact Support</a>
        </div>
        <div class="sidebar-footer">
            <div class="account-avatar">{{ strtoupper(substr((string) session('whmcs_client_id', 'RN'), 0, 2)) }}</div>
            <div class="account-meta"><strong>My Account</strong><small>Customer portal</small></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="signout-button" type="submit" aria-label="Sign out">↗</button></form>
        </div>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <button class="icon-button mobile-menu" type="button" aria-label="Open menu" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
            <label class="global-search"><span>⌕</span><input type="search" placeholder="Search services, domains, invoices..." aria-label="Search portal"></label>
            <div class="top-actions">
                <button class="icon-button notification-button" type="button" aria-label="Notifications">♧<i></i></button>
                <button class="icon-button theme-icon-button" type="button" data-theme-toggle aria-label="Switch theme" title="Switch theme">☼</button>
                <div class="account-menu"><span class="top-avatar">{{ strtoupper(substr((string) session('whmcs_client_id', 'RN'), 0, 2)) }}</span><strong>My Account</strong><span>⌄</span></div>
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