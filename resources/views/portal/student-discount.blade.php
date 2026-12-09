@extends('layouts.app')
@section('title','Student discount')
@section('breadcrumb','Student discount')
@section('content')
<div class="eyebrow">EXCLUSIVE STUDENT BENEFIT</div>
<h1 class="page-title">Make more room to learn.</h1>
<p class="page-intro">Special savings for eligible students on hosting and domain services.</p>
<article class="panel student-panel">
    <div>
        <div class="eyebrow">STUDENT DISCOUNT</div>
        <h2 style="font:800 23px 'Manrope',sans-serif;margin:8px 0">Your next idea deserves a place online.</h2>
        <p>Apply for student discounts and complete your eligibility verification through our secure student discount service.</p>
        @if($addonUrl)
            <a class="primary-button" style="display:inline-block;text-decoration:none;margin-top:9px" href="{{ $addonUrl }}">Apply for student discount →</a>
        @else
            <div class="notice" style="margin:15px 0 0"><strong>Applications are temporarily unavailable.</strong><span>Please contact customer support for assistance.</span></div>
        @endif
    </div>
    <div class="student-symbol">✦</div>
</article>
@endsection
