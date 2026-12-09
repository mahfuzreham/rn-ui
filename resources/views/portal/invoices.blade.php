@extends('layouts.app')
@section('title','Invoices')
@section('breadcrumb','Invoices')
@section('content')
<div class="page-heading-row"><div><h1 class="page-title">My Invoices</h1></div><div class="breadcrumbs-mini">Invoices <span>›</span> My Invoices</div></div>
<section class="detail-card invoice-card">
    <div class="invoice-tabs" role="tablist"><button type="button" class="invoice-tab active" data-filter="all">All Invoices ({{ count($invoices) }})</button><button type="button" class="invoice-tab" data-filter="unpaid">Unpaid ({{ collect($invoices)->filter(fn($i)=>strtolower($i['status'] ?? '')==='unpaid')->count() }})</button><button type="button" class="invoice-tab" data-filter="paid">Paid ({{ collect($invoices)->filter(fn($i)=>strtolower($i['status'] ?? '')==='paid')->count() }})</button></div>
    <div class="domain-toolbar"><label class="table-search"><span>⌕</span><input id="invoiceSearch" type="search" placeholder="Search invoice..." aria-label="Search invoices"></label></div>
    @if(($api_errors['invoices'] ?? false))
        <div class="empty-state">Invoice information is temporarily unavailable. Please try again shortly.</div>
    @elseif(count($invoices))
        <div class="responsive-table-wrap"><table class="portal-table" id="invoiceTable"><thead><tr><th>Invoice #</th><th>Description</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead><tbody>
        @foreach($invoices as $invoice)
            @php $status = strtolower($invoice['status'] ?? 'unknown'); @endphp
            <tr data-status="{{ $status }}" data-search="{{ strtolower(($invoice['id'] ?? '').' '.($invoice['total'] ?? '').' '.($invoice['status'] ?? '')) }}">
                <td><strong class="domain-name">INV-{{ $invoice['id'] ?? '—' }}</strong></td>
                <td>{{ $invoice['description'] ?? $invoice['item'] ?? 'Account services' }}</td>
                <td>{{ $invoice['total'] ?? '—' }}</td>
                <td>{{ $invoice['duedate'] ?? '—' }}</td>
                <td><span class="status-tag {{ $status }}">{{ $invoice['status'] ?? 'Unknown' }}</span></td>
                <td><a class="manage-button" href="{{ route('invoices.pay',['invoice'=>(int)($invoice['id'] ?? 0)]) }}">{{ $status === 'unpaid' ? 'View / Pay' : 'View' }}</a></td>
            </tr>
        @endforeach
        </tbody></table></div>
        <div class="table-footer"><span id="invoiceCount">Showing {{ count($invoices) }} results</span><span>Billing history</span></div>
    @else
        <div class="empty-state">No invoices found.</div>
    @endif
</section>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const table=document.getElementById('invoiceTable');if(!table)return;
 const rows=Array.from(table.querySelectorAll('tbody tr')),search=document.getElementById('invoiceSearch'),tabs=Array.from(document.querySelectorAll('.invoice-tab')),count=document.getElementById('invoiceCount');
 let filter='all',query='';
 function render(){let shown=0;rows.forEach(row=>{const statusMatch=filter==='all'||row.dataset.status===filter;const searchMatch=(row.dataset.search||'').includes(query);const visible=statusMatch&&searchMatch;row.hidden=!visible;if(visible)shown++;});if(count)count.textContent='Showing '+shown+' results';}
 tabs.forEach(tab=>tab.addEventListener('click',()=>{filter=tab.dataset.filter;tabs.forEach(t=>t.classList.toggle('active',t===tab));render();}));
 if(search)search.addEventListener('input',()=>{query=search.value.trim().toLowerCase();render();});
});
</script>
@endsection