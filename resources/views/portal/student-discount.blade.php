@extends('layouts.app')
@section('title','Student Discount')
@section('breadcrumb','Student Discount')
@section('content')
<h1>Student Discount</h1>
<article class="panel data-panel"><p>Student Discount eligibility and verification are managed by the configured WHMCS Student Discount addon.</p>
@if($addonUrl)
<a class="row-action" href="{{ $addonUrl }}">Open Student Discount application ↗</a>
@else
<div class="notice"><strong>Addon connection not configured.</strong><span>Ask the portal administrator to configure the HTTPS addon application URL in Admin Settings. The addon must remain the authority for student verification.</span></div>
@endif
</article>
@endsection
