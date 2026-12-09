@extends('layouts.app')
@section('title','Order Hosting')
@section('breadcrumb','Order Hosting')
@section('content')
<div class="page-heading-row">
    <div>
        <h1 class="page-title">Order Hosting</h1>
        <p class="page-intro">Browse services by category and choose the right plan for your website or business.</p>
    </div>
</div>

<div class="order-intro-strip">
    <strong>Find your perfect service</strong>
    <span>Explore ResellNom products grouped by their WHMCS categories.</span>
</div>

@if(!empty($productCategories))
    <nav class="order-category-nav" aria-label="Service categories">
        @foreach($productCategories as $category)
            <a href="#{{ $category['id'] }}">{{ $category['name'] }} <span>{{ count($category['products']) }}</span></a>
        @endforeach
    </nav>

    @foreach($productCategories as $category)
        <section class="order-category-section" id="{{ $category['id'] }}">
            <div class="order-category-heading">
                <div>
                    <span class="eyebrow">SERVICE CATEGORY</span>
                    <h2>{{ $category['name'] }}</h2>
                </div>
                <span class="order-category-count">{{ count($category['products']) }} {{ count($category['products']) === 1 ? 'plan' : 'plans' }}</span>
            </div>
            <div class="order-products-grid">
                @foreach($category['products'] as $product)
                    <article class="panel order-product-card">
                        <div class="order-product-icon">▤</div>
                        <div class="eyebrow">{{ $category['name'] }}</div>
                        <h2>{{ $product['name'] ?? 'Hosting product' }}</h2>
                        <p class="muted order-description">{{ $product['description'] ?? 'Reliable service for your website and business.' }}</p>
                        <div class="order-price">{{ $product['pricing']['BDT']['monthly'] ?? $product['pricing']['USD']['monthly'] ?? 'See checkout for price' }} <small>/ month</small></div>
                        <ul class="order-feature-list">
                            <li>Reliable hosting infrastructure</li>
                            <li>Secure customer billing</li>
                            <li>ResellNom support</li>
                        </ul>
                        <form method="POST" action="{{ route('orders.submit') }}">
                            @csrf
                            <input type="hidden" name="pid" value="{{ (int)($product['pid'] ?? 0) }}">
                            <label>Billing cycle
                                <select name="billingcycle">
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="annually">Annually</option>
                                </select>
                            </label>
                            <label>Payment method
                                <select name="paymentmethod" required>
                                    <option value="">Select a payment method</option>
                                    @foreach(($paymentMethods ?? []) as $module => $displayName)
                                        <option value="{{ $module }}" @selected(old('paymentmethod', config('whmcs.default_payment_method', '')) === $module)>{{ $displayName }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @if(empty($paymentMethods))
                                <p class="muted order-payment-note">No payment methods are currently available. Please contact support or check payment gateway settings.</p>
                            @endif
                            <label>Domain name (optional)
                                <input name="domain" maxlength="253" value="{{ old('domain') }}" placeholder="yourdomain.com">
                            </label>
                            <button type="submit">Continue to order →</button>
                        </form>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
@else
    <article class="panel">
        <p class="empty-state">There are no services available to order right now. Please contact support for assistance.</p>
    </article>
@endif
@endsection
