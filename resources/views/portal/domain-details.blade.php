@extends('layouts.app')
@section('title','Domain details')
@section('breadcrumb')
<a href="{{ route('domains') }}">My domains</a> <span class="breadcrumb-divider">›</span> Domain details
@endsection
@section('content')
@php
    $domainName = $domain['domainname'] ?? $domain['domain'] ?? 'Domain';
    $expiry = $domain['nextduedate'] ?? $domain['expirydate'] ?? '—';
@endphp
<div class="portal-page-heading"><div><div class="eyebrow">YOUR ONLINE IDENTITY</div><h1 class="page-title">Domain details</h1><p class="page-intro">Registration and renewal information for {{ $domainName }}.</p></div><a class="outline-button" href="{{ route('domains') }}">← Back to domains</a></div>
<section class="detail-card">
    <div class="detail-card-heading"><h2>{{ $domainName }}</h2><span class="status-tag {{ strtolower($domain['status'] ?? '') }}">{{ $domain['status'] ?? 'Unknown' }}</span></div>
    <div class="detail-facts">
        <div class="detail-fact"><span class="fact-icon">◎</span><div><small>Domain name</small><strong>{{ $domainName }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◉</span><div><small>Status</small><strong>{{ $domain['status'] ?? 'Unknown' }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">▦</span><div><small>Registration date</small><strong>{{ $domain['registrationdate'] ?? $domain['regdate'] ?? '—' }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◷</span><div><small>Next due date</small><strong>{{ $expiry }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">＄</span><div><small>Recurring amount</small><strong>{{ isset($domain['recurringamount']) ? trim(($domain['currency'] ?? '').' '.number_format((float)$domain['recurringamount'],2)) : '—' }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">▤</span><div><small>Registration period</small><strong>{{ $domain['registrationperiod'] ?? '—' }} {{ isset($domain['registrationperiod']) ? 'year(s)' : '' }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◎</span><div><small>Nameserver 1</small><strong>{{ $domain['ns1'] ?? '—' }}</strong></div></div>
        <div class="detail-fact"><span class="fact-icon">◎</span><div><small>Nameserver 2</small><strong>{{ $domain['ns2'] ?? '—' }}</strong></div></div>
    </div>
</section>
<div class="notice notice-soft"><strong>Need to update this domain?</strong><span>Contact our support team and we’ll help with your domain settings.</span><a class="row-action" href="{{ route('tickets.create') }}">Contact support →</a></div>
@endsection
