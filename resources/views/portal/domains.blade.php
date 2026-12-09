@extends('layouts.app')
@section('title','Domains')
@section('breadcrumb','Domains')
@section('content')
<div class="eyebrow">YOUR ONLINE IDENTITY</div><h1 class="page-title">Domains</h1><p class="page-intro">Keep your domain names organised and stay ahead of renewal dates.</p>
<div class="panel data-panel">
    <div class="panel-heading"><div><h2>My domains</h2><p class="muted">{{ count($domains) }} registered domains</p></div></div>
    @forelse($domains as $domain)
    <div class="data-row"><div><strong>{{ $domain['domainname'] ?? $domain['domain'] ?? 'Domain' }}</strong><small>Expires: {{ $domain['expirydate'] ?? 'Not available' }}</small><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php?action=domaindetails&id={{ urlencode((string)($domain['id'] ?? '')) }}">Manage domain ↗</a></div><span class="status-tag {{ strtolower($domain['status'] ?? '') }}">{{ $domain['status'] ?? 'Unknown' }}</span></div>
    @empty<p class="empty-state">{{ ($api_errors['domains'] ?? false) ? 'Domains are temporarily unavailable. Please try again.' : 'No domains found in your account.' }}</p>@endforelse
</div>
@endsection
