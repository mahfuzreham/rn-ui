@extends('layouts.app')
@section('title','Support')
@section('breadcrumb','Support')
@section('content')
<div class="eyebrow">CUSTOMER CARE</div><h1 class="page-title">Support centre</h1><p class="page-intro">Get help from our team and follow your support conversations.</p>
<div class="panel data-panel">
    <div class="panel-heading"><div><h2>Your conversations</h2><p class="muted">{{ count($tickets) }} recent support tickets</p></div><a class="primary-button" style="text-decoration:none" href="{{ route('tickets.create') }}">Open a ticket +</a></div>
    @forelse($tickets as $ticket)
    <div class="data-row"><div><strong>{{ $ticket['tid'] ?? $ticket['id'] ?? 'Ticket' }} · {{ $ticket['subject'] ?? 'Support request' }}</strong><small>Last reply: {{ $ticket['lastreply'] ?? '—' }}</small><a class="row-action" href="{{ route('tickets.show',['ticket'=>(int)($ticket['tid'] ?? $ticket['id'] ?? 0)]) }}">View conversation ↗</a></div><span class="status-tag {{ strtolower($ticket['status'] ?? '') }}">{{ $ticket['status'] ?? 'Unknown' }}</span></div>
    @empty<p class="empty-state">{{ ($api_errors['tickets'] ?? false) ? 'Support conversations are temporarily unavailable. Please try again.' : 'No support tickets yet. Need help? Open a new ticket.' }}</p>@endforelse
</div>
@endsection
