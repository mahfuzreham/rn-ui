@extends('customer.layout')
@section('title','Support Tickets')
@section('content')
<div class="welcome-row"><div><div class="eyebrow">HELP CENTER</div><h1 class="page-title">Support Tickets</h1><p class="page-intro">Create a ticket and follow every response from our team.</p></div></div>
<div class="content-grid"><div class="panel"><h2>Open a new ticket</h2><form method="POST" action="{{ route('customer.tickets.store') }}">@csrf
<label>Subject<input name="subject" maxlength="255" required value="{{ old('subject') }}" placeholder="How can we help?"></label>
<label>Department<select name="department"><option>General</option><option>Billing</option><option>Technical</option><option>Domains</option></select></label>
<label>Priority<select name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option></select></label>
<label>Message<textarea name="message" required minlength="5" maxlength="12000" placeholder="Describe your issue...">{{ old('message') }}</textarea></label><button type="submit">Submit ticket</button></form></div>
<div class="panel"><h2>Your tickets</h2>@forelse($tickets as $ticket)<div class="data-row"><div><strong><a href="{{ route('customer.tickets.show',$ticket->id) }}">{{ $ticket->subject }}</a></strong><small>#{{ $ticket->id }} · {{ $ticket->department }} · {{ $ticket->created_at }}</small></div><span class="status-tag {{ in_array($ticket->status,['answered','customer_reply'])?'answered':'' }}">{{ str_replace('_',' ',$ticket->status) }}</span></div>@empty<div class="empty-state">You have no support tickets.</div>@endforelse</div></div>
@endsection