@extends('layouts.app')

@section('title', 'Overview')
@section('breadcrumb', 'Overview')

@section('content')
<div class="welcome-row">
    <div>
        <div class="eyebrow">YOUR ACCOUNT AT A GLANCE</div>
        <h1>Welcome back, {{ trim(($client['firstname'] ?? '').' '.($client['lastname'] ?? '')) ?: 'there' }}</h1>
        <p class="muted">Here’s what’s happening with your hosting and domains.</p>
    </div>
    <div class="welcome-mark">RN</div>
</div>

@if (in_array(true, $api_errors ?? [], true))
    <div class="notice">
        <strong>Some account details are temporarily unavailable.</strong>
        <span>Please refresh in a moment. If the issue continues, our support team can help.</span>
    </div>
@endif

<div class="section-heading">
    <div><h2>Account overview</h2><p class="muted">A clear view of your services and account activity.</p></div>
    <span class="live-pill"><i></i> Account connected</span>
</div>

<div class="stats-grid">
    <article class="stat-card"><div class="stat-top"><span>Active services</span><b class="stat-icon">▤</b></div><strong>{{ $stats['services'] }}</strong><small>Your hosting products</small></article>
    <article class="stat-card"><div class="stat-top"><span>Domains</span><b class="stat-icon">◎</b></div><strong>{{ $stats['domains'] }}</strong><small>Registered domains</small></article>
    <article class="stat-card"><div class="stat-top"><span>Unpaid invoices</span><b class="stat-icon">▧</b></div><strong>{{ $stats['unpaid_invoices'] }}</strong><small>Payments to review</small></article>
    <article class="stat-card"><div class="stat-top"><span>Open tickets</span><b class="stat-icon">◌</b></div><strong>{{ $stats['open_tickets'] }}</strong><small>Support conversations</small></article>
</div>

<article class="panel profile-panel">
    <div class="panel-heading"><div><h2>Account details</h2><p class="muted">Your contact and profile information</p></div><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php?action=details">Edit details ↗</a></div>
    <div class="profile-grid">
        <div><small>Full name</small><strong>{{ trim(($client['firstname'] ?? '').' '.($client['lastname'] ?? '')) ?: 'Not available' }}</strong></div>
        <div><small>Email address</small><strong>{{ $client['email'] ?? 'Not available' }}</strong></div>
        <div><small>Company</small><strong>{{ $client['companyname'] ?? '—' }}</strong></div>
        <div><small>Phone</small><strong>{{ $client['phonenumber'] ?? '—' }}</strong></div>
        <div><small>Country</small><strong>{{ $client['country'] ?? '—' }}</strong></div>
        <div><small>Account reference</small><strong>#{{ $clientId }}</strong></div>
    </div>
</article>

<div class="data-grid">
    <article class="panel data-panel" id="services">
        <div class="panel-heading"><div><h2>My services</h2><p class="muted">Your hosting products and services</p></div></div>
        @forelse ($services as $service)
            <div class="data-row">
                <div><strong>{{ $service['name'] ?? $service['product'] ?? 'Hosting service' }}</strong><small>{{ $service['domain'] ?? 'Service ID: '.($service['id'] ?? '—') }}</small><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php?action=productdetails&id={{ urlencode((string) ($service['id'] ?? '')) }}">Manage service ↗</a></div>
                <span class="status-tag {{ strtolower($service['status'] ?? '') }}">{{ $service['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['services'] ?? false) ? 'Services could not be loaded just now. Please try again.' : 'No hosting services found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel" id="domains">
        <div class="panel-heading"><div><h2>My domains</h2><p class="muted">Your registered domains</p></div></div>
        @forelse ($domains as $domain)
            <div class="data-row">
                <div><strong>{{ $domain['domainname'] ?? $domain['domain'] ?? 'Domain' }}</strong><small>Expires: {{ $domain['expirydate'] ?? 'Not available' }}</small><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php?action=domaindetails&id={{ urlencode((string) ($domain['id'] ?? '')) }}">Manage domain ↗</a></div>
                <span class="status-tag {{ strtolower($domain['status'] ?? '') }}">{{ $domain['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['domains'] ?? false) ? 'Domains could not be loaded just now. Please try again.' : 'No domains found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel" id="invoices">
        <div class="panel-heading"><div><h2>Recent invoices</h2><p class="muted">Your billing history</p></div></div>
        @forelse ($invoices as $invoice)
            <div class="data-row">
                <div><strong>Invoice #{{ $invoice['id'] ?? '—' }}</strong><small>Due: {{ $invoice['duedate'] ?? '—' }} · {{ $invoice['total'] ?? '' }}</small><a class="row-action" href="{{ route('invoices.pay', ['invoice' => (int)($invoice['id'] ?? 0)]) }}">View invoice ↗</a></div>
                <span class="status-tag {{ strtolower($invoice['status'] ?? '') }}">{{ $invoice['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['invoices'] ?? false) ? 'Invoices could not be loaded just now. Please try again.' : 'No invoices found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel" id="tickets">
        <div class="panel-heading"><div><h2>Support tickets</h2><p class="muted">Your latest support conversations</p></div><a class="row-action" href="{{ route('tickets.create') }}">New ticket +</a></div>
        @forelse ($tickets as $ticket)
            <div class="data-row">
                <div><strong>{{ $ticket['tid'] ?? $ticket['id'] ?? 'Ticket' }} · {{ $ticket['subject'] ?? 'Support request' }}</strong><small>{{ $ticket['lastreply'] ?? '' }}</small><a class="row-action" href="{{ route('tickets.show', ['ticket' => (int)($ticket['tid'] ?? $ticket['id'] ?? 0)]) }}">View conversation ↗</a></div>
                <span class="status-tag {{ strtolower($ticket['status'] ?? '') }}">{{ $ticket['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['tickets'] ?? false) ? 'Support tickets could not be loaded just now. Please try again.' : 'No support tickets found.' }}</p>
        @endforelse
    </article>
</div>
@endsection
