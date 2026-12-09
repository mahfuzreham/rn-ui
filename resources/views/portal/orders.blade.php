@extends('layouts.app')
@section('title','Order Hosting')
@section('breadcrumb','Order Hosting')
@section('content')
<div class="page-heading-row"><div><h1 class="page-title">Order Hosting</h1><p class="page-intro">Choose the right hosting plan for your website or business.</p></div></div>
<div class="order-intro-strip"><strong>Find your perfect hosting plan</strong><span>Secure, reliable hosting backed by ResellNom support.</span></div>
<div class="order-products-grid">
@forelse($products as $product)
<article class="panel order-product-card"><div class="order-product-icon">▤</div><div class="eyebrow">HOSTING PLAN</div><h2>{{ $product['name'] ?? 'Hosting product' }}</h2><p class="muted order-description">{{ $product['description'] ?? 'Reliable hosting for your website and business.' }}</p><div class="order-price">{{ $product['pricing']['BDT']['monthly'] ?? $product['pricing']['USD']['monthly'] ?? 'See checkout for price' }} <small>/ month</small></div><ul class="order-feature-list"><li>Reliable hosting infrastructure</li><li>Secure customer billing</li><li>ResellNom support</li></ul><form method="POST" action="{{ route('orders.submit') }}">@csrf<input type="hidden" name="pid" value="{{ (int)($product['pid'] ?? 0) }}"><label>Billing cycle<select name="billingcycle"><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="annually">Annually</option></select></label><label>Payment method<input name="paymentmethod" required value="{{ old('paymentmethod',config('whmcs.default_payment_method','')) }}" placeholder="Payment method"></label><label>Domain name (optional)<input name="domain" maxlength="253" value="{{ old('domain') }}" placeholder="yourdomain.com"></label><button type="submit">Continue to order →</button></form></article>
@empty<article class="panel"><p class="empty-state">There are no services available to order right now. Please contact support for assistance.</p></article>@endforelse
</div>
@endsection