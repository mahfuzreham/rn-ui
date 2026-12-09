@extends('layouts.app')
@section('title','Admin Settings')
@section('breadcrumb','Admin Settings')
@section('content')
<div class="welcome-row"><div><h1>Portal Settings</h1><p class="muted">Settings are encrypted at rest in Laravel storage. WHMCS remains the source of truth.</p></div><form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="theme-toggle">Admin sign out</button></form></div>
<article class="panel data-panel"><form method="POST" action="{{ route('admin.settings.save') }}">@csrf
<label>Student Discount addon URL (HTTPS)<input type="url" name="student_discount_url" value="{{ old('student_discount_url',$settings['student_discount_url'] ?? config('whmcs.student_discount_url')) }}" placeholder="https://my.resellnom.com/index.php?m=studentdiscount"></label>
<label>Default support department ID<input type="number" min="1" name="support_department_id" value="{{ old('support_department_id',$settings['support_department_id'] ?? config('whmcs.support_department_id')) }}"></label>
<label>Default payment method<input name="default_payment_method" value="{{ old('default_payment_method',$settings['default_payment_method'] ?? '') }}" placeholder="WHMCS gateway system name"></label>
<button class="theme-toggle" type="submit">Save settings</button></form></article>
@endsection
