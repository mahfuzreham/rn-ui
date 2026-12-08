@extends('layouts.app')

@section('title', 'Overview')
@section('breadcrumb', 'Overview')

@section('content')
<div class="welcome-row">
    <div>
        <div class="eyebrow">YOUR HOSTING WORKSPACE</div>
        <h1>Welcome, {{ trim(($client['firstname'] ?? '').' '.($client['lastname'] ?? '')) ?: 'ResellNom customer' }}</h1>
        <p class="muted">{{ $client['email'] ?? 'Email not available' }} · Client #{{ $clientId }}</p>
    </div>
    <div class="welcome-mark">RN</div>
</div>

@if (in_array(true, $api_errors, true))
    <div class="notice">
        <strong>Some WHMCS data could not be loaded.</strong>
        <span>Check API role permissions for GetClientsProducts, GetClientsDomains, GetInvoices and GetTickets.</span>
    </div>
@endif

<div class="section-heading">
    <div><h2>Account overview</h2><p class="muted">Live account data retrieved securely from WHMCS.</p></div>
    <span class="live-pill"><i></i> Connected to {{ $whmcsHost }}</span>
</div>

<div class="stats-grid">
    <article class="stat-card"><div class="stat-top"><span>Active services</span><b class="stat-icon">▣</b></div><strong>{{ $stats['services'] }}</strong><small>From your WHMCS account</small></article>
    <article class="stat-card"><div class="stat-top"><span>Domains</span><b class="stat-icon">◎</b></div><strong>{{ $stats['domains'] }}</strong><small>Registered domains</small></article>
    <article class="stat-card"><div class="stat-top"><span>Unpaid invoices</span><b class="stat-icon">▤</b></div><strong>{{ $stats['unpaid_invoices'] }}</strong><small>Awaiting payment</small></article>
    <article class="stat-card"><div class="stat-top"><span>Open tickets</span><b class="stat-icon">◇</b></div><strong>{{ $stats['open_tickets'] }}</strong><small>Support requests</small></article>
</div>


<article class="panel profile-panel">
    <div class="panel-heading"><div><h2>Account profile</h2><p class="muted">Customer identity from your WHMCS account</p></div><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php?action=details">Edit profile ↗</a></div>
    <div class="profile-grid">
        <div><small>Full name</small><strong>{{ trim(($client['firstname'] ?? '').' '.($client['lastname'] ?? '')) ?: 'Not available' }}</strong></div>
        <div><small>Email address</small><strong>{{ $client['email'] ?? 'Not available' }}</strong></div>
        <div><small>Company</small><strong>{{ $client['companyname'] ?? '—' }}</strong></div>
        <div><small>Phone</small><strong>{{ $client['phonenumber'] ?? '—' }}</strong></div>
        <div><small>Country</small><strong>{{ $client['country'] ?? '—' }}</strong></div>
        <div><small>Client ID</small><strong>#{{ $clientId }}</strong></div>
    </div>
</article>
\n<div class="data-grid">
    <article class="panel data-panel" id="services">
        <div class="panel-heading"><div><h2>My Services</h2><p class="muted">Your hosting products and services</p></div></div>
        @forelse ($services as $service)
            <div class="data-row">
                <div><strong>{{ $service['name'] ?? $service['product'] ?? 'Hosting service' }}</strong><small>{{ $service['domain'] ?? 'Service ID: '.($service['id'] ?? '—') }}</small><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php?action=productdetails&id={{ urlencode((string) ($service['id'] ?? '')) }}">Manage service ↗</a></div>
                <span class="status-tag">{{ $service['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ $errors['services'] ? 'Unable to load services. Check WHMCS API permissions.' : 'No hosting services found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel" id="domains">
        <div class="panel-heading"><div><h2>My Domains</h2><p class="muted">Your registered domains</p></div></div>
        @forelse ($domains as $domain)
            <div class="data-row">
                <div><strong>{{ $domain['domainname'] ?? $domain['domain'] ?? 'Domain' }}</strong><small>Expires: {{ $domain['expirydate'] ?? 'Not available' }}</small><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php?action=domaindetails&id={{ urlencode((string) ($domain['id'] ?? '')) }}">Manage domain ↗</a></div>
                <span class="status-tag">{{ $domain['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ $errors['domains'] ? 'Unable to load domains. Check WHMCS API permissions.' : 'No domains found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel" id="invoices">
        <div class="panel-heading"><div><h2>Recent Invoices</h2><p class="muted">Billing records from WHMCS</p></div></div>
        @forelse ($invoices as $invoice)
            <div class="data-row">
                <div><strong>Invoice #{{ $invoice['id'] ?? '—' }}</strong><small>Due: {{ $invoice['duedate'] ?? '—' }} · {{ $invoice['total'] ?? '' }}</small><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/viewinvoice.php?id={{ urlencode((string) ($invoice['id'] ?? '')) }}">View invoice ↗</a></div>
                <span class="status-tag">{{ $invoice['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ $errors['invoices'] ? 'Unable to load invoices. Check WHMCS API permissions.' : 'No invoices found.' }}</p>
        @endforelse
    </article>

    <article class="panel data-panel" id="tickets">
        <div class="panel-heading"><div><h2>Support Tickets</h2><p class="muted">Your latest support requests</p></div></div>
        @forelse ($tickets as $ticket)
            <div class="data-row">
                <div><strong>{{ $ticket['tid'] ?? $ticket['id'] ?? 'Ticket' }} · {{ $ticket['subject'] ?? 'Support request' }}</strong><small>{{ $ticket['lastreply'] ?? '' }}</small><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/viewticket.php?tid={{ urlencode((string) ($ticket['tid'] ?? $ticket['id'] ?? '')) }}">Open ticket ↗</a></div>
                <span class="status-tag">{{ $ticket['status'] ?? 'Unknown' }}</span>
            </div>
        @empty
            <p class="empty-state">{{ $errors['tickets'] ? 'Unable to load tickets. Check WHMCS API permissions.' : 'No support tickets found.' }}</p>
        @endforelse
    </article>
</div>
@endsection
