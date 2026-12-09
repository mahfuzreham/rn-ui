<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Platform Admin · ResellNom</title><link rel="stylesheet" href="{{ asset('css/portal.css') }}"></head>
<body><main style="max-width:440px;margin:10vh auto;padding:28px;background:#fff;border:1px solid #dce3ed;border-radius:16px">
<h1>ResellNom Admin</h1><p>Sign in to your standalone billing control panel.</p>
@if($errors->any())<p role="alert" style="color:#b42318">{{ $errors->first() }}</p>@endif
<form method="POST" action="{{ route('admin.authenticate') }}">@csrf
<label>Email<input type="email" name="email" required autocomplete="username" value="{{ old('email') }}"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button type="submit">Sign in</button></form></main></body></html>