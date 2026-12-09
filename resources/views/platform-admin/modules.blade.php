@extends('platform-admin.layout')
@section('title','Module Manager')
@section('content')
<h1>Addon & Module Manager</h1><p>Register modules for domain registrars, hosting panels, payment gateways, notifications and other addons. Registration does not execute uploaded code. Install and review trusted driver code before activation.</p>
<section style="padding:18px;border:1px solid #ddd;border-radius:12px;margin-bottom:20px"><h2>Register module</h2>
<form method="POST" action="{{ route('admin.modules.store') }}">@csrf
<label>Module key<input name="module_key" required maxlength="100" pattern="[A-Za-z0-9_-]+"></label>
<label>Name<input name="name" required maxlength="150"></label>
<label>Version<input name="version" required value="1.0.0"></label>
<label>Type<select name="type" required><option value="registrar">Domain Registrar</option><option value="hosting_panel">Hosting Panel</option><option value="payment_gateway">Payment Gateway</option><option value="notification">Notification</option><option value="addon">Other Addon</option></select></label>
<label>Provider class (optional)<input name="provider" maxlength="150" placeholder="App\\Modules\\Example\\ExampleProvider"></label>
<label>Description<textarea name="description" maxlength="2000"></textarea></label><button type="submit">Register module</button></form></section>
<h2>Registered modules</h2>
@foreach($modules as $module)<section style="padding:14px;border:1px solid #ddd;border-radius:10px;margin:10px 0"><strong>{{ $module->name }}</strong> · {{ $module->type }} · v{{ $module->version }} · {{ $module->status }}<p>{{ $module->description }}</p>
<form method="POST" action="{{ route('admin.modules.toggle',['module'=>$module->module_key]) }}">@csrf<button type="submit">{{ $module->status === 'active' ? 'Disable' : 'Enable' }}</button></form></section>@endforeach
@endsection