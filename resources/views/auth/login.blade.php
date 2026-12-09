@extends('auth.layout')
@section('title','Login')
@section('content')
<div class="eyebrow">Welcome back</div><h1>Sign in to ResellNom</h1><p class="sub">Access your hosting, domains, invoices and support.</p>
<form method="POST" action="{{ route('login.submit') }}">@csrf
<div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
<div class="field"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
<button class="btn" type="submit">Login securely →</button>
</form>
<div class="links"><a href="{{ route('password.request') }}">Forgot password?</a><a href="{{ route('register') }}">Create an account</a></div>
@endsection