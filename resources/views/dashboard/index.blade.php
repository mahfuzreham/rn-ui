@extends('layouts.app')

@section('title', 'Overview')
@section('breadcrumb', 'Overview')

@section('content')
@php
    $customerName = trim(($client['firstname'] ?? '').' '.($client['lastname'] ?? ''));
    $hasSyncIssue = in_array(true, $api_errors ?? [], true);
@endphp
<div class="dashboard-welcome">
    <div>
        <div class="eyebrow">YOUR HOSTING WORKSPACE</div>
        <h1>Welcome{{ $customerName !== '' ? ', '.e($customerName) : ' back' }}</h1>
        <p class="muted">{{ $client['email'] ?? 'Manage your hosting, domains and account from one place.' }}</p>
    </div>
    <div class="welcome-mark" aria-hidden="true">R</div>
</div>

@if ($hasSyncIssue)
    <div class="notice notice-soft">
        <strong>Some account information is temporarily unavailable.</strong>
        <span>Please refresh this page shortly. If the issue continues, our support team will be happy to help.</span>
    </div>
@endif

<div class="section-heading dashboard-section-heading">
    <div><h2>Account overview</h2><p class="muted">A quick look at your services and account activity.</p></div>
    <span class="live-pill"><i></i> {{ $hasSyncIssue ? 'Account sync pending' : 'Account connected' }}</span>
</div>

<div class="stats-grid">
    <a class="stat-card stat-card-link" href="{{ route('services') }}"><div class="stat-top"><span>Active services</span><b class="stat-icon">▤</b></div><strong>{{ $stats['services'] }}</strong><small>Your hosting products</small></a>
    <a class="stat-card stat-card-link" href="{{ route('domains') }}"><div class="stat-top"><span>Domains</span><b class="stat-icon">◎</b></div><strong>{{ $stats['domains'] }}</strong><small>Registered domains</small></a>
    <a class="stat-card stat-card-link" href="{{ route('invoices') }}"><div class="stat-top"><span>Unpaid invoices</span><b class="stat-icon">▧</b></div><strong>{{ $stats['unpaid_invoices'] }}</strong><small>Awaiting payment</small></a>
    <a class="stat-card stat-card-link" href="{{ route('support.index') }}"><div class="stat-top"><span>Open tickets</span><b class="stat-icon">◌</b></div><strong>{{ $stats['open_tickets'] }}</strong><small>Support requests</small></a>
</div>

<article class="panel profile-panel dashboard-profile">
    <div class="panel-heading"><div><h2>Account details</h2><p class="muted">Your contact and profile information</p></div></div>
    <div class="profile-grid">
        <div><small>Full name</small><strong>{{ $customerName !== '' ? $customerName : 'Not available' }}</strong></div>
        <div><small>Email address</small><strong>{{ $client['email'] ?? 'Not available' }}</strong></div>
        <div><small>Company</small><strong>{{ $client['companyname'] ?? '—' }}</strong></div>
        <div><small>Phone</small><strong>{{ $client['phonenumber'] ?? '—' }}</strong></div>
        <div><small>Country</small><strong>{{ $client['country'] ?? '—' }}</strong></div>
        <div><small>Account reference</small><strong>#{{ $clientId }}</strong></div>
    </div>
</article>

<div class="data-grid dashboard-lists">
    <article class="panel data-panel">
        <div class="panel-heading"><div><h2>My services</h2><p class="muted">Your hosting products and services</p></div><a class="row-action" href="{{ route('services') }}">View all →</a></div>
        @forelse ($services as $service)
            <div class="data-row">
                <div><strong>{{ $service['name'] ?? $service['product'] ?? 'Hosting service' }}</strong><small>{{ $service['domain'] ?? 'Service #'.($service['id'] ?? '—') }}</small><a class="row-action" href="{{ route('services.show', ['service' => (int)($service['id'] ?? $service['serviceid'] ?? 0)]) }}">View details →</a></div>
                <span class="status-tag {{ strtolower($service['status'] ?? '') }}">{{ $service['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['services'] ?? false) ? 'Service information is temporarily unavailable.' : 'No hosting services found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel">
        <div class="panel-heading"><div><h2>My domains</h2><p class="muted">Your registered domains</p></div><a class="row-action" href="{{ route('domains') }}">View all →</a></div>
        @forelse ($domains as $domain)
            <div class="data-row">
                <div><strong>{{ $domain['domainname'] ?? $domain['domain'] ?? 'Domain' }}</strong><small>Expires: {{ $domain['expirydate'] ?? 'Not available' }}</small></div>
                <span class="status-tag {{ strtolower($domain['status'] ?? '') }}">{{ $domain['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['domains'] ?? false) ? 'Domain information is temporarily unavailable.' : 'No domains found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel">
        <div class="panel-heading"><div><h2>Recent invoices</h2><p class="muted">Your billing history</p></div><a class="row-action" href="{{ route('invoices') }}">View all →</a></div>
        @forelse ($invoices as $invoice)
            <div class="data-row">
                <div><strong>Invoice #{{ $invoice['id'] ?? '—' }}</strong><small>Due: {{ $invoice['duedate'] ?? '—' }} · {{ $invoice['total'] ?? '' }}</small><a class="row-action" href="{{ route('invoices.pay', ['invoice' => (int)($invoice['id'] ?? 0)]) }}">View invoice →</a></div>
                <span class="status-tag {{ strtolower($invoice['status'] ?? '') }}">{{ $invoice['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['invoices'] ?? false) ? 'Billing information is temporarily unavailable.' : 'No invoices found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel">
        <div class="panel-heading"><div><h2>Support tickets</h2><p class="muted">Your latest support conversations</p></div><a class="row-action" href="{{ route('tickets.create') }}">New ticket +</a></div>
        @forelse ($tickets as $ticket)
            <div class="data-row">
                <div><strong>{{ $ticket['tid'] ?? $ticket['id'] ?? 'Ticket' }} · {{ $ticket['subject'] ?? 'Support request' }}</strong><small>{{ $ticket['lastreply'] ?? '' }}</small><a class="row-action" href="{{ route('tickets.show', ['ticket' => (int)($ticket['tid'] ?? $ticket['id'] ?? 0)]) }}">View conversation →</a></div>
                <span class="status-tag {{ strtolower($ticket['status'] ?? '') }}">{{ $ticket['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['tickets'] ?? false) ? 'Support information is temporarily unavailable.' : 'No support tickets found.' }}</p>
        @endforelse
    </article>
</div>
@endsection
