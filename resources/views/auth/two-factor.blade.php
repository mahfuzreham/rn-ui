@extends('auth.layout')
@section('title','Two-factor verification')
@section('content')
<div class="eyebrow">Additional security</div><h1>Verify it’s you</h1><p class="sub">Enter the verification code from your WHMCS two-factor authentication app.</p>
<form method="POST" action="{{ route('login.2fa.verify') }}">@csrf
<div class="field"><label for="key">Authentication code</label><input id="key" type="text" name="key" inputmode="numeric" autocomplete="one-time-code" maxlength="32" required autofocus></div>
<button class="btn" type="submit">Verify and continue →</button>
</form><div class="links"><a href="{{ route('login') }}">Cancel and sign in again</a></div>
@endsection