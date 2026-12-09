@extends('layouts.app')
@section('title','Support conversation')
@section('breadcrumb','Support')
@section('content')
<div class="eyebrow">SUPPORT CONVERSATION</div>
<h1 class="page-title">{{ $ticket['subject'] ?? 'Support request' }}</h1>
<p class="page-intro">Ticket #{{ $ticketId }} · {{ $ticket['status'] ?? '' }}</p>
<article class="panel data-panel" style="max-width:850px">
    <div class="data-row" style="border-top:0;padding-top:0"><div><strong>Your request</strong><p>{{ $ticket['message'] ?? '' }}</p></div></div>
    @foreach(($ticket['replies']['reply'] ?? []) as $reply)
        <div class="data-row"><div><strong>{{ $reply['admin'] ?? $reply['name'] ?? 'Support team' }}</strong><p>{{ $reply['message'] ?? '' }}</p></div></div>
    @endforeach
    <div style="border-top:1px solid var(--border);margin-top:18px;padding-top:18px">
        <h2 style="margin-bottom:13px">Add a reply</h2>
        <form method="POST" action="{{ route('tickets.reply',['ticket'=>$ticketId]) }}">@csrf
            <label>Your message<textarea name="message" rows="6" required maxlength="10000" placeholder="Write your reply…"></textarea></label>
            <button type="submit">Send reply →</button>
        </form>
    </div>
</article>
@endsection
