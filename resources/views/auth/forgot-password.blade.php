@extends('auth.layout')
@section('title','Reset password')
@section('content')
<div class="eyebrow">Account recovery</div><h1>Forgot your password?</h1><p class="sub">Enter your account email. WHMCS will send password reset instructions if an account exists.</p>
<form method="POST" action="{{ route('password.email') }}">@csrf
<div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus></div>
<button class="btn" type="submit">Send reset instructions</button>
</form><div class="links"><a href="{{ route('login') }}">Back to login</a></div>
@endsection