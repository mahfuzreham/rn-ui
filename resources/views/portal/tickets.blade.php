@extends('layouts.app')
@section('title','Open Support Ticket')
@section('breadcrumb','Support Tickets')
@section('content')
<div class="page-heading-row"><div><h1 class="page-title">Open Support Ticket</h1><p class="page-intro">Tell us how we can help. Our team will get back to you.</p></div><a class="outline-button" href="{{ route('support.index') }}">← Back to tickets</a></div>
<article class="detail-card ticket-form-card"><div class="panel-heading"><div><h2>How can we help?</h2><p class="muted">Please provide enough detail for our team to investigate.</p></div></div><form method="POST" action="{{ route('tickets.submit') }}">@csrf
<label>Department<input type="number" name="deptid" min="1" required value="{{ old('deptid',$departmentId) }}"></label>
<label>Subject<input name="subject" maxlength="200" required value="{{ old('subject') }}" placeholder="Briefly describe your issue"></label>
<label>Priority<select name="priority"><option value="Low">Low</option><option value="Medium" selected>Medium</option><option value="High">High</option></select></label>
<label>Message<textarea name="message" rows="8" required placeholder="Describe the issue and include any helpful details...">{{ old('message') }}</textarea></label>
<div class="form-actions"><button type="submit">Submit Support Ticket →</button><span>Your request will be linked to your customer account.</span></div>
</form></article>
@endsection