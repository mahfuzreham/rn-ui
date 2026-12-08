<!doctype html>
<html lang="en" data-theme="system">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <script defer src="{{ asset('js/theme.js') }}"></script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">R</span>
            <span>Resell<span class="brand-accent">Nom</span></span>
        </a>
        <div class="nav-label">WORKSPACE</div>
        <nav class="nav-menu" aria-label="Main navigation">
            <a class="nav-link active" href="{{ route('dashboard') }}">Overview</a>
            <a class="nav-link" href="#" aria-disabled="true">My Services <span class="soon">API pending</span></a>
            <a class="nav-link" href="#" aria-disabled="true">Domains <span class="soon">API pending</span></a>
            <a class="nav-link" href="#" aria-disabled="true">Order Hosting <span class="soon">API pending</span></a>
            <a class="nav-link" href="#" aria-disabled="true">Billing <span class="soon">API pending</span></a>
            <a class="nav-link" href="#" aria-disabled="true">Support <span class="soon">API pending</span></a>
            <a class="nav-link" href="#" aria-disabled="true">Student Discount <span class="soon">Addon pending</span></a>
        </nav>
        <div class="sidebar-footer">
            <span class="status-dot"></span>
            WHMCS-powered portal
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <button class="icon-button mobile-menu" type="button" aria-label="Open menu" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
            <div class="breadcrumb">Workspace <span>/</span> @yield('breadcrumb', 'Overview')</div>
            <div class="top-actions">
                <span class="environment">CLIENT PORTAL</span>
                <button class="theme-toggle" type="button" data-theme-toggle aria-label="Toggle color theme">◐ <span>Theme</span></button>
            </div>
        </header>
        <section class="page-content">
            @yield('content')
        </section>
        <footer class="footer">© {{ date('Y') }} ResellNom · Customer services powered by WHMCS</footer>
    </main>
</div>
</body>
</html>
