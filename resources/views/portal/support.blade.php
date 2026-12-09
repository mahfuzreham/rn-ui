@extends('layouts.app')
@section('title','Support Tickets')
@section('breadcrumb','Support Tickets')
@section('content')
<div class="page-heading-row"><div><h1 class="page-title">Support Tickets</h1><p class="page-intro">Get help, track your requests and contact our support team.</p></div><a class="primary-button" href="{{ route('tickets.create') }}">＋ Open Support Ticket</a></div>
<section class="detail-card support-list-card">
 <div class="domain-toolbar"><div><h2>Your Conversations</h2><p class="muted">{{ count($tickets) }} recent support tickets</p></div><label class="table-search"><span>⌕</span><input id="ticketSearch" type="search" placeholder="Search tickets..." aria-label="Search tickets"></label></div>
 @if(($api_errors['tickets'] ?? false))
 <p class="empty-state">Support information is temporarily unavailable. Please try again.</p>
 @elseif(count($tickets))
 <div class="responsive-table-wrap"><table class="portal-table" id="ticketTable"><thead><tr><th>Ticket #</th><th>Subject</th><th>Last Reply</th><th>Status</th><th>Action</th></tr></thead><tbody>
 @foreach($tickets as $ticket)
 <tr data-search="{{ strtolower(($ticket['tid'] ?? $ticket['id'] ?? '').' '.($ticket['subject'] ?? '').' '.($ticket['status'] ?? '')) }}"><td><strong>#{{ $ticket['tid'] ?? $ticket['id'] ?? '—' }}</strong></td><td>{{ $ticket['subject'] ?? 'Support request' }}</td><td>{{ $ticket['lastreply'] ?? '—' }}</td><td><span class="status-tag {{ strtolower($ticket['status'] ?? '') }}">{{ $ticket['status'] ?? 'Unknown' }}</span></td><td><a class="manage-button" href="{{ route('tickets.show',['ticket'=>(int)($ticket['tid'] ?? $ticket['id'] ?? 0)]) }}">View Ticket</a></td></tr>
 @endforeach
 </tbody></table></div>
 @else <p class="empty-state">No support tickets yet. Open a ticket if you need help.</p>@endif
</section>
<script>document.addEventListener('DOMContentLoaded',()=>{const i=document.getElementById('ticketSearch'),t=document.getElementById('ticketTable');if(!i||!t)return;i.addEventListener('input',()=>{const q=i.value.toLowerCase().trim();t.querySelectorAll('tbody tr').forEach(r=>r.hidden=!(r.dataset.search||'').includes(q));});});</script>
@endsection