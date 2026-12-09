@extends('layouts.app')
@section('title','Open Support Ticket')
@section('breadcrumb','Support')
@section('content')
<h1>Open a Support Ticket</h1><p class="muted">Your message is submitted to your WHMCS account.</p>
<article class="panel data-panel"><form method="POST" action="{{ route('tickets.submit') }}">@csrf
<label>Department ID<input type="number" name="deptid" min="1" required value="{{ old('deptid', config('whmcs.support_department_id')) }}"></label>
<label>Subject<input name="subject" maxlength="200" required value="{{ old('subject') }}"></label>
<label>Priority<select name="priority"><option>Low</option><option selected>Medium</option><option>High</option></select></label>
<label>Message<textarea name="message" rows="8" required>{{ old('message') }}</textarea></label>
<button class="theme-toggle" type="submit">Submit ticket</button></form></article>
@endsection
