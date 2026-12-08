@extends('layouts.app')

@section('title', 'Overview')
@section('breadcrumb', 'Overview')

@section('content')
<div class="welcome-row">
    <div>
        <div class="eyebrow">YOUR HOSTING WORKSPACE</div>
        <h1>Welcome to ResellNom</h1>
        <p class="muted">A modern place to manage your hosting, domains and billing.</p>
    </div>
    <div class="welcome-mark">RN</div>
</div>

<div class="notice">
    <strong>Portal foundation is ready.</strong>
    <span>Live customer data will appear after secure WHMCS authentication and API integration are configured.</span>
</div>

<div class="section-heading">
    <div><h2>Account overview</h2><p class="muted">Your key account information in one place.</p></div>
    <span class="live-pill"><i></i> WHMCS integration</span>
</div>

<div class="stats-grid">
    <article class="stat-card"><div class="stat-top"><span>Active services</span><b class="stat-icon">▣</b></div><strong>—</strong><small>Connect WHMCS API to load</small></article>
    <article class="stat-card"><div class="stat-top"><span>Domains</span><b class="stat-icon">◎</b></div><strong>—</strong><small>Connect WHMCS API to load</small></article>
    <article class="stat-card"><div class="stat-top"><span>Unpaid invoices</span><b class="stat-icon">▤</b></div><strong>—</strong><small>Connect WHMCS API to load</small></article>
    <article class="stat-card"><div class="stat-top"><span>Open tickets</span><b class="stat-icon">◇</b></div><strong>—</strong><small>Connect WHMCS API to load</small></article>
</div>

<div class="content-grid">
    <article class="panel">
        <div class="panel-heading"><div><h2>Getting started</h2><p class="muted">Deployment checklist for your portal.</p></div><span class="panel-icon">↗</span></div>
        <div class="check-row"><span class="check-number">01</span><div><strong>Deploy Laravel on billing.resellnom.com</strong><small>Point the domain document root to the Laravel public directory.</small></div></div>
        <div class="check-row"><span class="check-number">02</span><div><strong>Configure WHMCS API on my.resellnom.com</strong><small>Use a restricted API role and HTTPS.</small></div></div>
        <div class="check-row"><span class="check-number">03</span><div><strong>Enable verified customer authentication</strong><small>Complete the WHMCS identity and SSO flow before showing private data.</small></div></div>
    </article>
    <article class="panel integration-panel">
        <div class="panel-heading"><div><h2>Backend connection</h2><p class="muted">Configured integration target</p></div><span class="panel-icon">⌘</span></div>
        <div class="connection-row"><span>WHMCS host</span><strong>{{ parse_url(config('whmcs.base_url'), PHP_URL_HOST) }}</strong></div>
        <div class="connection-row"><span>API credentials</span><strong>{{ $whmcsConfigured ? 'Configured' : 'Not configured' }}</strong></div>
        <div class="connection-row"><span>API visibility</span><strong>Server-side only</strong></div>
        <div class="security-note">Customer accounts, passwords, services and billing records remain in WHMCS. This Laravel portal does not create duplicate customer accounts.</div>
    </article>
</div>
@endsection
