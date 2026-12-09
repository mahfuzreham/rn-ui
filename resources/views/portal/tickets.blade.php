@extends('layouts.app')
@section('title','Support')
@section('breadcrumb','Support')
@section('content')
<div class="eyebrow">WE'RE HERE TO HELP</div>
<h1 class="page-title">How can we help?</h1>
<p class="page-intro">Send a message to our support team. We’ll keep the conversation together in your account.</p>
<article class="panel data-panel" style="max-width:760px">
    <div class="panel-heading"><div><h2>Open a support ticket</h2><p class="muted">Share a few details and our team will get back to you.</p></div></div>
    <form method="POST" action="{{ route('tickets.submit') }}">@csrf
        <label>Department<input type="number" name="deptid" min="1" required value="{{ old('deptid', $departmentId) }}"></label>
        <label>Subject<input name="subject" maxlength="200" required value="{{ old('subject') }}" placeholder="What do you need help with?"></label>
        <label>Priority<select name="priority"><option>Low</option><option selected>Medium</option><option>High</option></select></label>
        <label>Message<textarea name="message" rows="8" required placeholder="Describe the issue and include any helpful details…">{{ old('message') }}</textarea></label>
        <button type="submit">Send support request →</button>
    </form>
</article>
@endsection
