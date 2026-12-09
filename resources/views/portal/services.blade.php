@extends('layouts.app')
@section('title','My services')
@section('breadcrumb','My services')
@section('content')
<div class="portal-page-heading"><div><div class="eyebrow">HOSTING & PRODUCTS</div><h1 class="page-title">My services</h1><p class="page-intro">View your hosting packages, service status and renewal information.</p></div><a class="green-button" href="{{ route('orders') }}">＋ Order new service</a></div>
<section class="detail-card domain-list-card">
    <div class="domain-toolbar"><div><h2>All services</h2><p class="muted">{{ count($services) }} service{{ count($services) === 1 ? '' : 's' }} in your account</p></div></div>
    @if(($api_errors['services'] ?? false))
        <div class="empty-state">Service information is temporarily unavailable. Please try again.</div>
    @elseif(count($services))
        <div class="responsive-table-wrap"><table class="portal-table"><thead><tr><th>Service</th><th>Primary domain</th><th>Registration date</th><th>Next due date</th><th>Status</th><th>Action</th></tr></thead><tbody>
        @foreach($services as $service)
            <tr>
                <td><strong class="domain-name">{{ $service['name'] ?? $service['product'] ?? 'Hosting service' }}</strong><small class="table-subtext">#{{ $service['id'] ?? $service['serviceid'] ?? '—' }}</small></td>
                <td>{{ $service['domain'] ?? '—' }}</td>
                <td>{{ $service['regdate'] ?? '—' }}</td>
                <td>{{ $service['nextduedate'] ?? '—' }}</td>
                <td><span class="status-tag {{ strtolower($service['status'] ?? '') }}">{{ $service['status'] ?? 'Unknown' }}</span></td>
                <td><a class="manage-button" href="{{ route('services.show',['service'=>(int)($service['id'] ?? $service['serviceid'] ?? 0)]) }}">Manage</a></td>
            </tr>
        @endforeach
        </tbody></table></div>
    @else
        <div class="empty-state">You do not have any services yet. Choose a hosting plan to get started.</div>
    @endif
</section>
@endsection
