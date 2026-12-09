@extends('admin.layout')
@section('title','Portal Administration')
@section('content')
<div class="admin-head"><div><div class="eyebrow">RESELLNOM CONTROL CENTRE</div><h1>Portal Administration</h1><p>Manage billing integration, customer-facing modules and promotional offers.</p></div><span class="status-tag {{ $whmcsConfigured ? 'active' : 'pending' }}">{{ $whmcsConfigured ? 'API credentials saved' : 'Integration not configured' }}</span></div>
<div class="admin-grid">
<section class="admin-card"><h2>WHMCS Secure Integration</h2><p>Connect the portal to your billing platform. Credentials are encrypted in private application storage and never shown after saving.</p>
<form class="admin-form" method="POST" action="{{ route('admin.settings.integration') }}">@csrf
<label>WHMCS application URL<input name="whmcs_base_url" type="url" required value="{{ old('whmcs_base_url',$settings['whmcs_base_url'] ?? 'https://my.resellnom.com') }}" readonly></label>
<label>API Identifier<input name="whmcs_identifier" required maxlength="255" value="{{ old('whmcs_identifier',$settings['whmcs_identifier'] ?? '') }}" autocomplete="off"></label>
<label>API Secret <span class="admin-muted">{{ $secretConfigured ? 'Secret already saved — leave blank to keep current secret.' : 'Enter the API secret.' }}</span><input name="whmcs_secret" type="password" maxlength="500" autocomplete="new-password" placeholder="{{ $secretConfigured ? 'Saved securely — leave blank to preserve' : 'Paste API secret' }}"></label>
<label>Student Discount application URL (HTTPS)<input name="student_discount_url" type="url" value="{{ old('student_discount_url',$settings['student_discount_url'] ?? '') }}" placeholder="https://my.resellnom.com/student-discount"></label>
<label>Default support department ID<input name="support_department_id" type="number" min="1" value="{{ old('support_department_id',$settings['support_department_id'] ?? '') }}"></label>
<label>Default payment gateway module name<input name="default_payment_method" value="{{ old('default_payment_method',$settings['default_payment_method'] ?? '') }}" placeholder="e.g. banktransfer"></label>
<button type="submit">Save encrypted integration</button></form>
<form method="POST" action="{{ route('admin.settings.test-integration') }}" style="margin-top:10px">@csrf<button class="admin-btn secondary" type="submit">Test secure connection (read-only)</button></form>
@if(!empty($settings['last_whmcs_test_at']))<p class="admin-muted" style="margin-top:10px">Last successful test: {{ $settings['last_whmcs_test_at'] }}</p>@endif
</section>
<section class="admin-card"><h2>Portal Module Permissions</h2><p>Control which customer portal areas are enabled. WHMCS API role permissions must separately be granted in WHMCS Admin; this screen does not alter WHMCS roles.</p>
<form class="admin-form" method="POST" action="{{ route('admin.settings.features') }}">@csrf
<div class="admin-checks">
@foreach(['dashboard'=>'Dashboard','services'=>'My Services','domains'=>'Domains','invoices'=>'Invoices','support'=>'Support Tickets','orders'=>'Order Hosting','student_discount'=>'Student Discount','promotions'=>'Promotional Offers'] as $key=>$label)
<label class="admin-check"><input type="checkbox" name="features[{{ $key }}]" value="1" {{ ($features[$key] ?? false) ? 'checked' : '' }}> {{ $label }}</label>
@endforeach
</div><button type="submit">Save module permissions</button></form>
<div style="margin-top:18px;padding:12px;border-radius:8px;background:var(--surface-2)"><strong style="font-size:11px">Required API access</strong><p class="admin-muted">Read: GetCurrencies, GetProducts, GetPaymentMethods, GetClientsDetails, GetClientsProducts, GetClientsDomains, GetInvoices, GetInvoice, GetTickets, GetTicket. Write only when needed: AddOrder, OpenTicket, AddTicketReply. Enable minimum required privileges in the WHMCS API role and restrict its IP allowlist to this portal server.</p></div>
</section>
<section class="admin-card admin-wide"><h2>Promotional Offers</h2><p>Create customer-facing campaign notices. Use HTTPS links only. Promotions are stored encrypted.</p>
<form class="admin-form" method="POST" action="{{ route('admin.promotions.store') }}">@csrf
<div class="admin-checks"><label>Offer title<input name="promo_title" maxlength="100" required placeholder="e.g. New Year Hosting Offer"></label><label>Promo code<input name="promo_code" maxlength="40" placeholder="e.g. RN2027"></label><label>Landing page URL (optional)<input name="promo_url" type="url" placeholder="https://resellnom.com/offer"></label><label>Expiry date (optional)<input name="promo_expires_at" type="date"></label></div>
<label>Description<textarea name="promo_description" rows="2" maxlength="500" required placeholder="Describe the offer and eligibility."></textarea></label>
<label>Status<select name="promo_status"><option value="draft">Draft</option><option value="active">Active</option></select></label><button type="submit">＋ Create promotion</button></form>
<div class="admin-list">@forelse($promotions as $promo)<div class="admin-promo"><div><strong>{{ $promo['title'] ?? 'Promotion' }}</strong><p>{{ $promo['description'] ?? '' }}</p><span class="admin-muted">{{ !empty($promo['code']) ? 'Code: '.$promo['code'].' · ' : '' }}{{ ucfirst($promo['status'] ?? 'draft') }}{{ !empty($promo['expires_at']) ? ' · Expires '.$promo['expires_at'] : '' }}</span></div><form method="POST" action="{{ route('admin.promotions.delete',['promotion'=>$promo['id']]) }}">@csrf @method('DELETE')<button class="admin-btn secondary" type="submit" onclick="return confirm('Remove this promotion?')">Remove</button></form></div>@empty<p class="admin-muted">No promotions created yet.</p>@endforelse</div>
</section>
<section class="admin-card admin-wide"><h2>Security checklist</h2><p>Keep the integration least-privileged and protect the admin account.</p><ul class="admin-muted" style="line-height:2"><li>Use a dedicated WHMCS API role and unique identifier/secret.</li><li>Allowlist only the Server B public IP in WHMCS API access restrictions.</li><li>Keep HTTPS certificate verification enabled.</li><li>Set a long unique PORTAL_ADMIN_PASSWORD and APP_KEY; never share credentials in chat.</li><li>Back up the encrypted settings file and the matching APP_KEY together.</li><li>Rotate the API secret immediately if it is exposed.</li></ul></section>
</div>
@endsection