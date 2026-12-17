@extends('customer.layout')
@section('title','My Domains')
@section('content')
<div class="welcome-row"><div><div class="eyebrow">SERVICES</div><h1 class="page-title">My Domains</h1><p class="page-intro">Manage and review domains linked to your ResellNom account.</p></div></div>
<div class="panel"><div class="panel-heading"><div><h2>Domain portfolio</h2><p class="muted">Only domains registered to your account are shown.</p></div><span class="status-tag">{{ $domains->count() }} domains</span></div>
@if($domains->isEmpty())<div class="empty-state">No domains are linked to your account yet. Domains purchased through ResellNom will appear here.</div>@else
@foreach($domains as $domain)<div class="data-row"><div><strong>{{ $domain->domain }}</strong><small>{{ $domain->registrar ?: 'Registrar not specified' }} · Registered {{ $domain->registration_date ?: 'Not available' }} · Expires {{ $domain->expiry_date ?: 'Not available' }}<br><small>Next due: {{ $domain->next_due_date ?: 'Not available' }}</small>@if($domain->nameservers)<small>Nameservers: {{ implode(', ', (array) json_decode($domain->nameservers, true)) }}</small>@endif</small></div><span class="status-tag {{ strtolower($domain->status)==='active'?'active':'' }}">{{ str_replace('_',' ',$domain->status) }}</span></div>@endforeach
@endif</div>
@endsection