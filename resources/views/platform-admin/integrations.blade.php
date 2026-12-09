@extends('platform-admin.layout')
@section('title','Integration Manager')
@section('content')
<h1>Integration Manager</h1>
<p>Credentials are encrypted at rest. Every saved integration remains disabled until its trusted driver is installed and tested.</p>
<section style="padding:18px;border:1px solid #ddd;border-radius:12px;margin:16px 0"><h2>Payment Gateway</h2>
<form method="POST" action="{{ route('admin.integrations.save',['type'=>'gateway']) }}">@csrf
<label>Gateway key<input name="key" required placeholder="bkash"></label><label>Display name<input name="display_name" required placeholder="bKash Merchant"></label><label>Driver class<input name="driver" required value="App\\Modules\\Payments\\BkashTokenizedCheckoutDriver"></label>
<label>App key<input name="credentials[app_key]"></label><label>App secret<input name="credentials[app_secret]" type="password"></label><label>Username<input name="credentials[username]"></label><label>Password<input name="credentials[password]" type="password"></label><label><input type="checkbox" name="test_mode" value="1" checked> Sandbox / Test mode</label><button>Save gateway</button></form>
@foreach($gateways as $item)<p>{{ $item->display_name }} · {{ $item->gateway_key }} · {{ $item->enabled ? 'Enabled' : 'Disabled' }} · {{ $item->test_mode ? 'Sandbox' : 'Live' }}</p><form method="POST" action="{{ route('admin.integrations.test',['type'=>'gateway','key'=>$item->gateway_key]) }}">@csrf<button>Test credentials & enable</button></form>@endforeach</section>
<section style="padding:18px;border:1px solid #ddd;border-radius:12px;margin:16px 0"><h2>Hosting Panel</h2>
<form method="POST" action="{{ route('admin.integrations.save',['type'=>'panel']) }}">@csrf
<label>Panel key<input name="key" required placeholder="cpanel-primary"></label><label>Display name<input name="display_name" required></label><label>Driver class<input name="driver" required value="App\\Modules\\Hosting\\CpanelWhmDriver"></label><label>Panel API URL<input type="url" name="base_url"></label><label>WHM username<input name="credentials[username]" required placeholder="root or reseller"></label><label>WHM API token<input type="password" name="credentials[token]" required></label><button>Save panel</button></form>
@foreach($panels as $item)<p>{{ $item->display_name }} · {{ $item->panel_key }} · {{ $item->enabled ? 'Enabled' : 'Disabled' }}</p><form method="POST" action="{{ route('admin.integrations.test',['type'=>'panel','key'=>$item->panel_key]) }}">@csrf<button>Test & enable</button></form>@endforeach</section>
<section style="padding:18px;border:1px solid #ddd;border-radius:12px;margin:16px 0"><h2>Domain Registrar</h2>
<form method="POST" action="{{ route('admin.integrations.save',['type'=>'registrar']) }}">@csrf
<label>Registrar key<input name="key" required placeholder="spaceship-primary"></label><label>Display name<input name="display_name" required></label><label>Driver class<input name="driver" required value="App\\Modules\\Domains\\SpaceshipRegistrarDriver"></label><label>API key<input type="password" name="credentials[api_key]"></label><label>API secret<input type="password" name="credentials[api_secret]"></label><button>Save registrar</button></form>
@foreach($registrars as $item)<p>{{ $item->display_name }} · {{ $item->registrar_key }} · {{ $item->enabled ? 'Enabled' : 'Disabled' }}</p><form method="POST" action="{{ route('admin.integrations.test',['type'=>'registrar','key'=>$item->registrar_key]) }}">@csrf<button>Test & enable</button></form>@endforeach</section>
@endsection