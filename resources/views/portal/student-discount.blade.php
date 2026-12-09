@extends('layouts.app')
@section('title','Student Discount')
@section('breadcrumb','Student Discount')
@section('content')
<h1>Student Discount</h1>
<article class="panel data-panel"><p>Apply for student discounts and complete your eligibility verification through our secure student discount service.</p>
@if($addonUrl)
<a class="row-action" href="{{ $addonUrl }}">Open Student Discount application ↗</a>
@else
<div class="notice"><strong>Application temporarily unavailable.</strong><span>Our student discount application is currently being configured. Please contact customer support for assistance.</span></div>
@endif
</article>
@endsection
