@extends('auth.layout')
@section('title','Create account')
@section('content')
<div class="eyebrow">Join ResellNom</div><h1>Create your account</h1><p class="sub">Your account is securely created in the ResellNom billing system.</p>
<form method="POST" action="{{ route('register.submit') }}">@csrf
<div class="grid"><div class="field"><label for="firstname">First name</label><input id="firstname" name="firstname" value="{{ old('firstname') }}" autocomplete="given-name" required></div><div class="field"><label for="lastname">Last name</label><input id="lastname" name="lastname" value="{{ old('lastname') }}" autocomplete="family-name" required></div></div>
<div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></div>
<div class="field"><label for="phonenumber">Phone / WhatsApp</label><input id="phonenumber" name="phonenumber" value="{{ old('phonenumber') }}" autocomplete="tel" required></div>
<div class="field"><label for="address1">Address</label><input id="address1" name="address1" value="{{ old('address1') }}" autocomplete="street-address" required></div>
<div class="grid"><div class="field"><label for="city">City</label><input id="city" name="city" value="{{ old('city') }}" autocomplete="address-level2" required></div><div class="field"><label for="state">State / District</label><input id="state" name="state" value="{{ old('state') }}" autocomplete="address-level1" required></div></div>
<div class="grid"><div class="field"><label for="postcode">Postcode</label><input id="postcode" name="postcode" value="{{ old('postcode') }}" autocomplete="postal-code" required></div><div class="field"><label for="country">Country code</label><input id="country" name="country" value="{{ old('country','BD') }}" minlength="2" maxlength="2" required></div></div>
<div class="field"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required></div>
<div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></div>
<div class="check"><input id="terms" type="checkbox" name="terms" value="1" required><label for="terms">I agree to the ResellNom Terms of Service and Privacy Policy.</label></div>
<button class="btn" type="submit">Create account →</button>
</form><div class="links"><a href="{{ route('login') }}">Already have an account? Login</a></div>
@endsection