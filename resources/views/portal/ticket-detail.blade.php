@extends('layouts.app')
@section('title','Support Ticket')
@section('breadcrumb','Support Ticket')
@section('content')
<h1>{{ $ticket['subject'] ?? 'Support Ticket' }}</h1>
<p class="muted">Ticket #{{ $ticketId }} · {{ $ticket['status'] ?? '' }}</p>
<article class="panel data-panel">
<p>{{ $ticket['message'] ?? '' }}</p>
@foreach(($ticket['replies']['reply'] ?? []) as $reply)
<div class="data-row"><div><strong>{{ $reply['admin'] ?? $reply['name'] ?? 'Reply' }}</strong><p>{{ $reply['message'] ?? '' }}</p></div></div>
@endforeach
<form method="POST" action="{{ route('tickets.reply',['ticket'=>$ticketId]) }}">@csrf
<label>Your reply<textarea name="message" rows="6" required maxlength="10000"></textarea></label>
<button class="theme-toggle" type="submit">Send reply</button></form>
</article>
@endsection
