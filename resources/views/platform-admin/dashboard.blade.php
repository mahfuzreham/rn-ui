@extends('platform-admin.layout')
@section('title','Dashboard')
@section('content')
<h1>Standalone Billing Administration</h1><p>WHMCS-independent ResellNom platform control centre.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px">
@foreach($counts as $label=>$count)<section style="padding:18px;border:1px solid #ddd;border-radius:12px"><small>{{ ucfirst($label) }}</small><h2>{{ $count }}</h2></section>@endforeach
</div>
<h2>Installed modules</h2><table style="width:100%;text-align:left"><thead><tr><th>Name</th><th>Type</th><th>Version</th><th>Status</th></tr></thead><tbody>
@forelse($modules as $module)<tr><td>{{ $module->name }}</td><td>{{ $module->type }}</td><td>{{ $module->version }}</td><td>{{ $module->status }}</td></tr>@empty<tr><td colspan="4">No modules registered yet.</td></tr>@endforelse
</tbody></table>
@endsection