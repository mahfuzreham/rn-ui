@extends('platform-admin.layout')
@section('title','Platform Settings')
@section('content')
<h1>Platform Settings</h1><p>SMTP credentials are encrypted at rest. Leave password blank to retain the saved password.</p>
<section style="padding:18px;border:1px solid #ddd;border-radius:12px"><h2>SMTP Configuration</h2>
<form method="POST" action="{{ route('admin.settings.smtp') }}">@csrf
<label>SMTP Host<input name="host" required value="{{ old('host',$mail->host ?? '') }}" placeholder="smtp.example.com"></label>
<label>Port<input type="number" name="port" required value="{{ old('port',$mail->port ?? 587) }}"></label>
<label>Encryption<select name="encryption"><option value="">None</option><option value="tls" @selected(($mail->encryption ?? '')==='tls')>STARTTLS</option><option value="ssl" @selected(($mail->encryption ?? '')==='ssl')>SSL</option></select></label>
<label>Username<input name="username" value="{{ old('username',$mail->username ?? '') }}"></label>
<label>Password<input type="password" name="password" autocomplete="new-password" placeholder="Leave blank to keep current"></label>
<label>From email<input type="email" name="from_address" required value="{{ old('from_address',$mail->from_address ?? '') }}"></label>
<label>From name<input name="from_name" required value="{{ old('from_name',$mail->from_name ?? 'ResellNom') }}"></label><button type="submit">Save SMTP</button></form>
<form method="POST" action="{{ route('admin.settings.smtp-test') }}" style="margin-top:14px">@csrf<label>Send test email to<input type="email" name="test_email" required></label><button type="submit">Send test</button></form></section>
<h2>Integration areas</h2><ul><li>Payment gateways configured: {{ $gatewayCount }}</li><li>Hosting panels configured: {{ $panelCount }}</li><li>Domain registrars configured: {{ $registrarCount }}</li></ul>
@endsection