@extends('layouts.app')
@section('title','Services')
@section('breadcrumb','Services')
@section('content')
<div class="eyebrow">YOUR PRODUCTS</div><h1 class="page-title">Services</h1><p class="page-intro">Manage your hosting plans and active services.</p>
<div class="panel data-panel">
    <div class="panel-heading"><div><h2>All services</h2><p class="muted">{{ count($services) }} services in your account</p></div><a class="primary-button" style="text-decoration:none" href="{{ route('orders') }}">Order a service +</a></div>
    @forelse($services as $service)
    <div class="data-row"><div><strong>{{ $service['name'] ?? $service['product'] ?? 'Hosting service' }}</strong><small>{{ $service['domain'] ?? 'Service #'.($service['id'] ?? '—') }}</small><a class="row-action" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php?action=productdetails&id={{ urlencode((string)($service['id'] ?? '')) }}">Manage service ↗</a></div><span class="status-tag {{ strtolower($service['status'] ?? '') }}">{{ $service['status'] ?? 'Unknown' }}</span></div>
    @empty<p class="empty-state">{{ ($api_errors['services'] ?? false) ? 'Services are temporarily unavailable. Please try again.' : 'You do not have any services yet.' }}</p>@endforelse
</div>
@endsection
