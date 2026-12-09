@extends('layouts.app')
@section('title','Support Conversation')
@section('breadcrumb','Support Tickets')
@section('content')
<div class="page-heading-row"><div><div class="eyebrow">SUPPORT CONVERSATION</div><h1 class="page-title">{{ $ticket['subject'] ?? 'Support request' }}</h1><p class="page-intro">Ticket #{{ $ticketId }} · {{ $ticket['status'] ?? '' }}</p></div><a class="outline-button" href="{{ route('support.index') }}">← All tickets</a></div>
<article class="detail-card conversation-card">
 <div class="conversation-message customer-message"><div class="conversation-avatar">ME</div><div><strong>Your request</strong><p>{{ $ticket['message'] ?? '' }}</p></div></div>
 @foreach(($ticket['replies']['reply'] ?? []) as $reply)
 <div class="conversation-message"><div class="conversation-avatar support-avatar">RN</div><div><strong>{{ $reply['admin'] ?? $reply['name'] ?? 'Support team' }}</strong><p>{{ $reply['message'] ?? '' }}</p></div></div>
 @endforeach
 <div class="reply-area"><h2>Add a reply</h2><form method="POST" action="{{ route('tickets.reply',['ticket'=>$ticketId]) }}">@csrf<label>Your message<textarea name="message" rows="6" required maxlength="10000" placeholder="Write your reply..."></textarea></label><button type="submit">Send Reply →</button></form></div>
</article>
@endsection