@extends('platform-admin.layout')
@section('title','Orders')
@section('content')
<h1>Orders & Manual Payment Review</h1><p>Only record a manual payment after verifying the transaction directly in the payment provider or bank account.</p>
@foreach($orders as $order)<section style="padding:16px;border:1px solid #ddd;border-radius:12px;margin:12px 0"><strong>{{ $order->order_number ?: ('Order #'.$order->id) }}</strong> · {{ $order->status }}<p>{{ $order->first_name }} {{ $order->last_name }} ({{ $order->email }})</p><p>{{ $order->currency_code }} {{ $order->total }}</p><pre>{{ json_encode(json_decode($order->order_data ?? '{}',true), JSON_PRETTY_PRINT) }}</pre>
@if($order->status !== 'paid')<form method="POST" action="{{ route('admin.orders.manual-payment',['order'=>$order->id]) }}">@csrf<label>Verified transaction ID<input name="transaction_id" required maxlength="190"></label><label>Gateway / channel<input name="gateway" required placeholder="bKash / Nagad / Bank"></label><button type="submit">Record verified payment</button></form>@endif</section>@endforeach
@endsection