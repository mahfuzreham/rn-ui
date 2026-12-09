@extends('layouts.app')
@section('title','Dashboard')
@section('breadcrumb','Dashboard')
@section('content')
@php
    $customerName = trim(($client['firstname'] ?? '').' '.($client['lastname'] ?? ''));
    $firstName = $client['firstname'] ?? ($customerName ?: 'there');
    $hasSyncIssue = in_array(true, $api_errors ?? [], true);
    $upcoming = collect($services)->filter(fn($item) => !empty($item['nextduedate']))->sortBy('nextduedate')->take(3);
@endphp
@if(($portalFeatures['promotions'] ?? true) && !empty($portalPromotions))
@foreach($portalPromotions as $promo)
<section class="notice notice-soft promotion-notice"><div><strong>{{ $promo['title'] }}</strong><span>{{ $promo['description'] }}</span>@if(!empty($promo['code']))<small>Use code: <b>{{ $promo['code'] }}</b></small>@endif</div>@if(!empty($promo['url']))<a class="primary-button" href="{{ $promo['url'] }}" target="_blank" rel="noopener noreferrer">View offer →</a>@endif</section>
@endforeach
@endif
<section class="welcome-banner">
    <div class="welcome-copy">
        <span class="welcome-kicker">YOUR HOSTING WORKSPACE</span>
        <h1>Welcome back,<br>{{ $customerName !== '' ? $customerName : 'ResellNom customer' }} <span>👋</span></h1>
        <p>Manage your hosting, domains, invoices and support<br class="desktop-only"> from a single place.</p>
        <div class="welcome-actions"><a class="primary-button" href="{{ route('orders') }}">Order New Service <span>→</span></a><a class="secondary-button" href="{{ route('tickets.create') }}">Open Support Ticket</a></div>
    </div>
    <div class="welcome-art" aria-hidden="true"><img src="{{ asset('images/hosting-servers.svg') }}" alt=""></div>
</section>
@if($hasSyncIssue)
    <div class="notice notice-soft"><strong>Some account information could not be loaded.</strong><span>Please refresh shortly. If the issue continues, contact our support team.</span></div>
@endif
<section class="stats-grid dashboard-stats">
    <a class="stat-card stat-card-link" href="{{ route('services') }}"><div class="stat-top"><span class="stat-icon stat-blue">▤</span></div><strong>{{ $stats['services'] }}</strong><small>Active Services</small></a>
    <a class="stat-card stat-card-link" href="{{ route('domains') }}"><div class="stat-top"><span class="stat-icon stat-cyan">◎</span></div><strong>{{ $stats['domains'] }}</strong><small>Domains</small></a>
    <a class="stat-card stat-card-link" href="{{ route('invoices') }}"><div class="stat-top"><span class="stat-icon stat-red">▧</span></div><strong>{{ $stats['unpaid_invoices'] }}</strong><small>Unpaid Invoice</small></a>
    <a class="stat-card stat-card-link" href="{{ route('support.index') }}"><div class="stat-top"><span class="stat-icon stat-purple">♧</span></div><strong>{{ $stats['open_tickets'] }}</strong><small>Open Tickets</small></a>
</section>
<div class="dashboard-columns">
    <article class="panel data-panel">
        <div class="panel-heading"><h2>▤ &nbsp;Your Active Services</h2><a class="row-action" href="{{ route('services') }}">View All →</a></div>
        @forelse(collect($services)->take(4) as $service)
            <div class="data-row dashboard-service-row">
                <span class="service-mini-icon">▤</span>
                <div><strong>{{ $service['name'] ?? $service['product'] ?? 'Hosting service' }}</strong><small>{{ $service['domain'] ?? 'Service #'.($service['id'] ?? '—') }}</small></div>
                <span class="status-tag {{ strtolower($service['status'] ?? '') }}">{{ $service['status'] ?? 'Unknown' }}</span>
                <a class="row-chevron" href="{{ route('services.show',['service'=>(int)($service['id'] ?? $service['serviceid'] ?? 0)]) }}">›</a>
            </div>
        @empty
            <p class="empty-state">{{ ($api_errors['services'] ?? false) ? 'Service information is temporarily unavailable.' : 'No active services yet.' }}</p>
        @endforelse
    </article>
    <article class="panel data-panel">
        <div class="panel-heading"><h2>◷ &nbsp;Upcoming Renewals</h2><a class="row-action" href="{{ route('services') }}">View All →</a></div>
        @forelse($upcoming as $service)
            @php
                try { $renewalDays = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($service['nextduedate'])->startOfDay(), false); } catch (\Throwable $e) { $renewalDays = null; }
            @endphp
            <div class="data-row dashboard-renewal-row">
                <span class="service-mini-icon">◎</span>
                <div><strong>{{ $service['domain'] ?? $service['name'] ?? 'Service renewal' }}</strong><small>Renews on {{ $service['nextduedate'] }}</small></div>
                @if($renewalDays !== null)<span class="renewal-pill">{{ max(0,$renewalDays) }} days</span>@endif
            </div>
        @empty
            <p class="empty-state">No upcoming renewals to show.</p>
        @endforelse
        @if($upcoming->isEmpty() && count($domains))
            @foreach(collect($domains)->take(2) as $domain)
                <div class="data-row dashboard-renewal-row"><span class="service-mini-icon">◎</span><div><strong>{{ $domain['domainname'] ?? $domain['domain'] ?? 'Domain' }}</strong><small>Renews on {{ $domain['nextduedate'] ?? $domain['expirydate'] ?? '—' }}</small></div></div>
            @endforeach
        @endif
    </article>
</div>
@endsection