@extends('layouts.app')
@section('title','Student Discount')
@section('breadcrumb','Student Discount')
@section('content')
<div class="eyebrow">EXCLUSIVE STUDENT BENEFIT</div>
<h1 class="page-title">Student Discount</h1>
<p class="page-intro">Make more room to learn with special savings on hosting and domain services.</p>
<article class="student-hero-card">
 <div class="student-hero-copy"><span class="student-chip">RESSELLNOM STUDENT PROGRAM</span><h2>Your next big idea<br>deserves a place online.</h2><p>Are you a student building your portfolio, learning to code or launching your first project? Apply for student benefits through our secure verification process.</p>
 @if($addonUrl)<a class="primary-button" href="{{ $addonUrl }}">Apply for Student Discount <span>→</span></a>@else<div class="notice"><strong>Applications are temporarily unavailable.</strong><span>Please contact customer support for assistance.</span></div>@endif
 </div><div class="student-graphic" aria-hidden="true"><div class="student-cap">✦</div><div class="student-orbit">RN</div></div>
</article>
<section class="student-benefits"><article class="panel"><span>◇</span><h3>Student-friendly hosting</h3><p>Build and publish your learning projects online.</p></article><article class="panel"><span>✓</span><h3>Eligibility verification</h3><p>Submit your application through our secure student service.</p></article><article class="panel"><span>↗</span><h3>Grow your portfolio</h3><p>Give your ideas and projects a home on the web.</p></article></section>
@endsection