@extends('platform-admin.layout')
@section('title','Product Catalog')
@section('content')
<h1>Products & Pricing</h1><p>Create hosting, domain, VPS, dedicated server and SSL products for sale.</p>
<section style="padding:18px;border:1px solid #ddd;border-radius:12px"><h2>Add product</h2><form method="POST" action="{{ route('admin.products.store') }}">@csrf
<label>Product name<input name="name" required maxlength="190"></label><label>SKU<input name="sku" maxlength="80"></label>
<label>Type<select name="product_type"><option value="hosting">Shared / Reseller Hosting</option><option value="domain">Domain</option><option value="vps">VPS</option><option value="dedicated">Dedicated Server</option><option value="ssl">SSL</option><option value="other">Other</option></select></label>
<label>Description<textarea name="description"></textarea></label><label>Price<input type="number" step="0.00000001" min="0" name="price" required></label><label>Setup fee<input type="number" step="0.00000001" min="0" name="setup_fee" value="0"></label>
<label>Currency<select name="currency_code"><option>BDT</option><option>USD</option><option>EUR</option></select></label>
<label>Billing cycle<select name="billing_cycle"><option value="one_time">One time</option><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="semi_annually">Semi-annually</option><option value="annually">Annually</option><option value="biennially">Biennially</option><option value="triennially">Triennially</option></select></label>
<label>Product configuration JSON<textarea name="configuration" placeholder='{"disk":"10GB","ram":"2GB","location":"BD"}'></textarea></label><button>Create product</button></form></section>
<h2>Product list</h2><table style="width:100%;text-align:left"><tr><th>Name</th><th>Type</th><th>Price</th><th>Cycle</th><th>Status</th></tr>@foreach($products as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->product_type }}</td><td>{{ $p->currency_code }} {{ $p->price }}</td><td>{{ $p->billing_cycle }}</td><td>{{ $p->status }}</td></tr>@endforeach</table>
@endsection