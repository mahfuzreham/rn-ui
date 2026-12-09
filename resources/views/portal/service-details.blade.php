@extends('layouts.app')
@section('title','Service details')
@section('breadcrumb')<a href="{{ route('services') }}">My services</a> <span class="breadcrumb-divider">›</span> Service details@endsection
@section('content')
@php
    $name = $service['name'] ?? $service['product'] ?? 'Hosting service';
    $domain = $service['domain'] ?? '—';
    $status = $service['status'] ?? 'Unknown';
    $registered = $service['regdate'] ?? $service['registrationdate'] ?? '—';
    $nextDue = $service['nextduedate'] ?? '—';
    $amount = $service['recurringamount'] ?? null;
    $currencyCode = (string) ($currencyInfo['code'] ?? (is_string($service['currency'] ?? null) ? $service['currency'] : ''));
    $currencyPrefix = (string) ($currencyInfo['prefix'] ?? '');
    $currencySuffix = (string) ($currencyInfo['suffix'] ?? '');
    if ($currencyCode === 'BDT' && $currencyPrefix === '' && $currencySuffix === '') {
        $currencyPrefix = '৳';
    }
    $formattedAmount = $amount !== null
        ? trim($currencyPrefix . number_format((float) $amount, 2) . ($currencySuffix !== '' ? ' ' . $currencySuffix : ''))
        : '—';
    $billing = $service['billingcycle'] ?? '';
    $server = $service['servername'] ?? $service['serverhostname'] ?? '—';
    $ip = $service['dedicatedip'] ?? $service['serverip'] ?? '—';
    $ns1 = $service['ns1'] ?? $service['nameserver1'] ?? '—';
    $ns2 = $service['ns2'] ?? $service['nameserver2'] ?? '—';
    $diskUsed = (float)($service['diskusage'] ?? 0);
    $diskLimit = (float)($service['disklimit'] ?? 0);
    $bwUsed = (float)($service['bwusage'] ?? 0);
    $bwLimit = (float)($service['bwlimit'] ?? 0);
    $diskPct = $diskLimit > 0 ? min(100, $diskUsed / $diskLimit * 100) : 0;
    $bwPct = $bwLimit > 0 ? min(100, $bwUsed / $bwLimit * 100) : 0;
    $formatBytes = static function(float $mb): string { return $mb >= 1024 ? number_format($mb / 1024, 2).' GB' : number_format($mb, 0).' MB'; };
@endphp
<div class="portal-page-heading"><div><div class="eyebrow">MY SERVICES</div><h1 class="page-title">Service details</h1></div><a class="outline-button" href="{{ route('services') }}">← Back to services</a></div>

<section class="detail-card">
    <div class="detail-card-heading"><h2>Billing Details</h2><span class="status-tag {{ strtolower($status) }}">{{ $status }}</span></div>
    <div class="detail-facts">
        <div class="detail-fact"><span class="fact-icon">▤</span><div><small>Service name</small><strong>{{ $name }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◎</span><div><small>Primary domain</small><strong>{{ $domain }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◉</span><div><small>Status</small><strong>{{ $status }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">▦</span><div><small>Registration date</small><strong>{{ $registered }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◷</span><div><small>Renewal date</small><strong>{{ $nextDue }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">＄</span><div><small>Recurring amount</small><strong>{{ $amount !== null ? $formattedAmount.' / '.($billing ?: 'billing cycle') : '—' }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">▣</span><div><small>Payment method</small><strong>{{ $service['paymentmethod'] ?? 'Managed in billing account' }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">▦</span><div><small>Service type</small><strong>{{ $service['groupname'] ?? $service['type'] ?? 'Hosting' }}</strong></div></div>
    </div>
</section>

<section class="detail-card">
    <div class="detail-card-heading"><h2>Control Panel Login Details</h2></div>
    <div class="detail-facts detail-facts-four">
        <div class="detail-fact"><span class="fact-icon">▣</span><div><small>Control panel</small><a class="green-button" href="{{ route('tickets.create') }}">Get Login Help</a></div></div>
        <div class="detail-fact"><span class="fact-icon">♙</span><div><small>Username</small><strong>{{ $service['username'] ?? 'Not available' }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">▣</span><div><small>Password</small><strong class="muted">••••••••</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">♢</span><div><small>Security</small><a class="outline-button" href="{{ route('tickets.create') }}">Request Password Reset</a></div></div>
    </div>
    <p class="detail-security-note">For your security, password details remain protected. Use the secure support process if you need to reset your hosting password.</p>
</section>

<section class="detail-card">
    <div class="detail-card-heading"><h2>Server Details</h2></div>
    <div class="detail-facts detail-facts-four">
        <div class="detail-fact"><span class="fact-icon">▣</span><div><small>Server name / FTP host</small><strong>{{ $server }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">⌘</span><div><small>Server IP address</small><strong>{{ $ip }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◎</span><div><small>Nameserver 1</small><strong>{{ $ns1 }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◎</span><div><small>Nameserver 2</small><strong>{{ $ns2 }}</strong></div></div>
    </div>
</section>

<div class="usage-grid">
    <section class="detail-card usage-card">
        <div class="detail-card-heading"><h2>Disk usage</h2></div>
        @if($diskLimit > 0)
            <div class="usage-gauge" style="--usage:{{ $diskPct }}%"><div class="usage-gauge-inner"><strong>{{ number_format($diskPct,1) }}%</strong><small>Used</small></div></div>
            <div class="usage-legend"><span><i class="legend-limit"></i>Disk limit<strong>{{ $formatBytes($diskLimit) }}</strong></span><span><i class="legend-used"></i>Current usage<strong>{{ $formatBytes($diskUsed) }}</strong></span><span><i class="legend-free"></i>Free space<strong>{{ $formatBytes(max(0,$diskLimit-$diskUsed)) }}</strong></span></div>
        @else<p class="empty-state">Disk usage information is not available from the hosting server.</p>@endif
    </section>
    <section class="detail-card usage-card">
        <div class="detail-card-heading"><h2>Bandwidth usage</h2></div>
        @if($bwLimit > 0)
            <div class="usage-gauge" style="--usage:{{ $bwPct }}%"><div class="usage-gauge-inner"><strong>{{ number_format($bwPct,1) }}%</strong><small>Used</small></div></div>
            <div class="usage-legend"><span><i class="legend-limit"></i>Bandwidth limit<strong>{{ $formatBytes($bwLimit) }}</strong></span><span><i class="legend-used"></i>Current usage<strong>{{ $formatBytes($bwUsed) }}</strong></span><span><i class="legend-free"></i>Available<strong>{{ $formatBytes(max(0,$bwLimit-$bwUsed)) }}</strong></span></div>
        @else<p class="empty-state">Bandwidth usage information is not available from the hosting server.</p>@endif
    </section>
</div>
@endsection
