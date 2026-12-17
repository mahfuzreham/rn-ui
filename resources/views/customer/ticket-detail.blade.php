@extends('customer.layout')
@section('title','Ticket #'.$ticket->id)
@section('content')
<div class="welcome-row"><div><div class="eyebrow">HELP CENTER / TICKET #{{ $ticket->id }}</div><h1 class="page-title">{{ $ticket->subject }}</h1><p class="page-intro">Status: {{ $ticket->status }} · Priority: {{ $ticket->priority }}</p></div><a class="row-action" href="{{ route('customer.tickets') }}">← All tickets</a></div>
<div class="panel">@foreach($replies as $reply)<div class="data-row" style="align-items:flex-start"><div><strong>{{ ucfirst($reply->author_type) }}</strong><small>{{ $reply->sent_at }}</small><p style="white-space:pre-wrap">{{ $reply->message }}</p></div></div>@endforeach
@if($ticket->status!=='closed')<form method="POST" action="{{ route('customer.tickets.reply',$ticket->id) }}">@csrf<label>Reply<textarea name="message" required maxlength="12000" placeholder="Write your reply..."></textarea></label><button type="submit">Send reply</button></form>@else<div class="empty-state">This ticket is closed.</div>@endif</div>
@endsection