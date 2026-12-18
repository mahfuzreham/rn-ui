@extends('platform-admin.layout')
@section('title','Dashboard')
@section('content')
<div class="rn-admin-dashboard-head">
<div><span class="eyebrow">RESELLNOM OPERATIONS</span><h1>Control Center</h1><p>Monitor your billing platform, products and customer activity.</p></div>
<span class="status-tag active">Platform workspace</span>
</div>
<div class="rn-admin-metrics">
@foreach($counts as $label=>$count)
<section class="stat-card"><div class="stat-top"><span>{{ ucfirst(str_replace('_',' ',$label)) }}</span><span class="stat-icon">{{ $loop->iteration }}</span></div><strong>{{ number_format((int)$count) }}</strong><small>Current records</small></section>
@endforeach
</div>
<section class="panel rn-admin-modules">
<div class="panel-heading"><div><h2>Installed modules</h2><p class="muted">Enabled platform capabilities</p></div><span class="status-tag">{{ $modules->count() }} modules</span></div>
<div style="overflow-x:auto"><table><thead><tr><th>Name</th><th>Type</th><th>Version</th><th>Status</th></tr></thead><tbody>
@forelse($modules as $module)<tr><td><strong>{{ $module->name }}</strong></td><td>{{ ucfirst($module->type) }}</td><td>{{ $module->version }}</td><td><span class="status-tag {{ strtolower($module->status)==='active'?'active':'' }}">{{ $module->status }}</span></td></tr>@empty<tr><td colspan="4">No modules registered yet.</td></tr>@endforelse
</tbody></table></div>
</section>
@endsection