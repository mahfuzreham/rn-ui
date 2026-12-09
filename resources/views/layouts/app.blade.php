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
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">R</span><span>Resell<span class="brand-accent">Nom</span></span></a>
        <div class="nav-label">WORKSPACE</div>
        <nav class="nav-menu" aria-label="Main navigation">
            <a class="nav-link" href="{{ route('dashboard') }}">Overview</a>
            <a class="nav-link" href="{{ route('dashboard') }}#services">My Services</a>
            <a class="nav-link" href="{{ route('dashboard') }}#domains">Domains</a>
            <a class="nav-link" href="{{ route('dashboard') }}#invoices">Invoices</a>
            <a class="nav-link" href="{{ route('tickets.create') }}">Open Support Ticket</a>
            <a class="nav-link" href="{{ route('orders') }}">Order Hosting</a>
            <a class="nav-link" href="{{ route('student-discount') }}">Student Discount</a>
        </nav>
        <div class="sidebar-footer"><span class="status-dot"></span> WHMCS Client #{{ session('whmcs_client_id') }}
            <form method="POST" action="{{ route('logout') }}" style="margin-top:12px">@csrf<button class="theme-toggle" type="submit">Sign out</button></form>
        </div>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <button class="icon-button mobile-menu" type="button" aria-label="Open menu" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
            <div class="breadcrumb">Workspace <span>/</span> @yield('breadcrumb', 'Overview')</div>
            <div class="top-actions"><span class="environment">CLIENT PORTAL</span><button class="theme-toggle" type="button" data-theme-toggle aria-label="Toggle color theme">◐ <span>Theme</span></button></div>
        </header>
        <section class="page-content">
            @if (session('status'))<div class="notice"><strong>Notice</strong><span>{{ session('status') }}</span></div>@endif
            @if ($errors->any())<div class="notice"><strong>Please review your input</strong><span>{{ $errors->first() }}</span></div>@endif
            @yield('content')
        </section>
        <footer class="footer">© {{ date('Y') }} ResellNom · Customer services powered by WHMCS</footer>
    </main>
</div>
</body>
</html>
