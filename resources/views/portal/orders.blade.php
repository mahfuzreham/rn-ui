@extends('layouts.app')
@section('title','Order Hosting')
@section('breadcrumb','Order Hosting')
@section('content')
<h1>Order Hosting</h1><p class="muted">Products and prices are supplied by WHMCS.</p>
<div class="data-grid">
@forelse($products as $product)
<article class="panel data-panel"><h2>{{ $product['name'] ?? 'Hosting product' }}</h2><p>{{ $product['description'] ?? '' }}</p><strong>{{ $product['pricing']['USD']['monthly'] ?? $product['pricing']['BDT']['monthly'] ?? 'See checkout for price' }}</strong>
<form method="POST" action="{{ route('orders.submit') }}">@csrf
<input type="hidden" name="pid" value="{{ (int)($product['pid'] ?? 0) }}">
<label>Billing cycle<select name="billingcycle"><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="annually">Annually</option></select></label>
<label>Payment method<input name="paymentmethod" required placeholder="e.g. banktransfer"></label>
<label>Domain (optional)<input name="domain" maxlength="253"></label><button class="theme-toggle" type="submit">Continue to order</button></form></article>
@empty<p class="empty-state">No orderable products returned. Check WHMCS GetProducts API permissions and product visibility.</p>@endforelse
</div>
@endsection
