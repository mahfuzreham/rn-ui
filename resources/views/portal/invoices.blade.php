@extends('layouts.app')
@section('title','Invoices')
@section('breadcrumb','Invoices')
@section('content')
<div class="eyebrow">BILLING CENTRE</div><h1 class="page-title">Invoices</h1><p class="page-intro">Review your billing history and take care of outstanding payments.</p>
<div class="panel data-panel">
    <div class="panel-heading"><div><h2>Recent invoices</h2><p class="muted">Your latest billing records</p></div></div>
    @forelse($invoices as $invoice)
    <div class="data-row"><div><strong>Invoice #{{ $invoice['id'] ?? '—' }}</strong><small>Due {{ $invoice['duedate'] ?? '—' }} · {{ $invoice['total'] ?? '' }}</small><a class="row-action" href="{{ route('invoices.pay', ['invoice'=>(int)($invoice['id'] ?? 0)]) }}">View invoice ↗</a></div><span class="status-tag {{ strtolower($invoice['status'] ?? '') }}">{{ $invoice['status'] ?? 'Unknown' }}</span></div>
    @empty<p class="empty-state">{{ ($api_errors['invoices'] ?? false) ? 'Invoices are temporarily unavailable. Please try again.' : 'No invoices found.' }}</p>@endforelse
</div>
@endsection
