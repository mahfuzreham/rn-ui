@extends('layouts.app')
@section('title','Order services')
@section('breadcrumb','Order services')
@section('content')
<h1 class="page-title">Find your next service</h1>
<p class="page-intro">Choose a hosting plan that fits your project. You can review your order before checkout.</p>
<div class="data-grid">
@forelse($products as $product)
<article class="panel data-panel">
    <div class="eyebrow">HOSTING PLAN</div>
    <h2 style="margin-top:8px">{{ $product['name'] ?? 'Hosting product' }}</h2>
    <p class="muted" style="min-height:42px;margin:8px 0 14px">{{ $product['description'] ?? 'Reliable hosting for your website and business.' }}</p>
    <div class="order-price">{{ $product['pricing']['USD']['monthly'] ?? $product['pricing']['BDT']['monthly'] ?? 'See checkout for price' }} <small>/ billing cycle</small></div>
    <form method="POST" action="{{ route('orders.submit') }}">@csrf
        <input type="hidden" name="pid" value="{{ (int)($product['pid'] ?? 0) }}">
        <label>Billing cycle<select name="billingcycle"><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="annually">Annually</option></select></label>
        <label>Payment method<input name="paymentmethod" required placeholder="Choose at checkout"></label>
        <label>Domain name (optional)<input name="domain" maxlength="253" placeholder="yourdomain.com"></label>
        <button type="submit">Continue to order →</button>
    </form>
</article>
@empty
<article class="panel data-panel"><p class="empty-state">There are no services available to order right now. Please contact support for assistance.</p></article>
@endforelse
</div>
@endsection
