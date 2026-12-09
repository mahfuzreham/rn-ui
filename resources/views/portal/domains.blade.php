@extends('layouts.app')
@section('title','My domains')
@section('breadcrumb','My domains')
@section('content')
@php
    $today = now();
@endphp
<div class="portal-page-heading">
    <div><div class="eyebrow">YOUR ONLINE IDENTITY</div><h1 class="page-title">My domains</h1><p class="page-intro">Manage registrations, check renewal dates and keep your domains up to date.</p></div>
    <a class="green-button" href="{{ route('orders') }}">＋ Order New Domain</a>
</div>
<section class="detail-card domain-list-card">
    <div class="domain-toolbar"><div><h2>My Domains</h2><p class="muted">{{ count($domains) }} domain{{ count($domains) === 1 ? '' : 's' }} in your account</p></div><label class="table-search"><span>⌕</span><input id="domainSearch" type="search" placeholder="Type a keyword…" aria-label="Search domains"></label></div>
    @if(($api_errors['domains'] ?? false))
        <div class="empty-state">Domain information is temporarily unavailable. Please refresh the page in a moment.</div>
    @elseif(count($domains))
        <div class="responsive-table-wrap">
            <table class="portal-table" id="domainsTable">
                <thead><tr><th>Domain Name</th><th>Pricing</th><th>Registration Date</th><th>Next Due Date</th><th>Status</th><th>Remaining</th><th>Action</th></tr></thead>
                <tbody>
                @foreach($domains as $domain)
                    @php
                        $dueRaw = $domain['nextduedate'] ?? $domain['expirydate'] ?? null;
                        try { $daysLeft = $dueRaw ? (int) $today->copy()->startOfDay()->diffInDays(CarbonCarbon::parse($dueRaw)->startOfDay(), false) : null; } catch (Throwable) { $daysLeft = null; }
                        $remainingPct = $daysLeft === null ? 0 : max(3, min(100, ($daysLeft / 365) * 100));
                        $barClass = $daysLeft !== null && $daysLeft <= 30 ? 'urgent' : ($daysLeft !== null && $daysLeft <= 90 ? 'warning' : 'healthy');
                        $domainName = $domain['domainname'] ?? $domain['domain'] ?? 'Domain';
                    @endphp
                    <tr data-domain="{{ strtolower($domainName) }}">
                        <td><strong class="domain-name">{{ $domainName }}</strong></td>
                        <td>{{ isset($domain['recurringamount']) ? trim(($domain['currency'] ?? '').' '.number_format((float)$domain['recurringamount'],2).'/'.($domain['registrationperiod'] ?? 1).' Year(s)') : '—' }}</td>
                        <td>{{ $domain['registrationdate'] ?? $domain['regdate'] ?? '—' }}</td>
                        <td>{{ $dueRaw ?: '—' }}</td>
                        <td><span class="status-tag {{ strtolower($domain['status'] ?? '') }}">{{ $domain['status'] ?? 'Unknown' }}</span></td>
                        <td><div class="remaining-cell"><div class="remaining-track"><i class="{{ $barClass }}" style="width:{{ $remainingPct }}%"></i></div><small>{{ $daysLeft === null ? 'Not available' : ($daysLeft < 0 ? abs($daysLeft).' days overdue' : $daysLeft.' days remaining') }}</small></div></td>
                        <td><a class="manage-button" href="{{ route('domains.show', ['domain' => (int)($domain['id'] ?? $domain['domainid'] ?? 0)]) }}">Manage</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="table-footer domain-pagination"><span id="domainCount">Showing {{ min(5, count($domains)) }} to {{ min(5, count($domains)) }} of {{ count($domains) }} results</span><div class="pagination-controls"><button type="button" id="domainPrev" disabled>Previous</button><span id="domainPage">1</span><button type="button" id="domainNext">Next</button></div></div>
    @else
        <div class="empty-state">You do not have any registered domains yet. Order a domain to get started.</div>
    @endif
</section>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const input=document.getElementById('domainSearch'),table=document.getElementById('domainsTable');
 if(!table)return;
 const rows=Array.from(table.querySelectorAll('tbody tr')),count=document.getElementById('domainCount');
 const prev=document.getElementById('domainPrev'),next=document.getElementById('domainNext'),pageLabel=document.getElementById('domainPage');
 const pageSize=5;let page=1,filtered=rows;
 function render(){
   const pages=Math.max(1,Math.ceil(filtered.length/pageSize));page=Math.min(page,pages);
   rows.forEach(row=>row.hidden=true);
   const start=(page-1)*pageSize;filtered.slice(start,start+pageSize).forEach(row=>row.hidden=false);
   if(count)count.textContent=filtered.length?'Showing '+(start+1)+' to '+Math.min(start+pageSize,filtered.length)+' of '+filtered.length+' results':'No matching domains';
   if(pageLabel)pageLabel.textContent=String(page);
   if(prev)prev.disabled=page<=1;
   if(next)next.disabled=page>=pages;
 }
 if(input)input.addEventListener('input',function(){
   const q=this.value.trim().toLowerCase();
   filtered=rows.filter(row=>row.dataset.domain.includes(q));page=1;render();
 });
 if(prev)prev.addEventListener('click',()=>{if(page>1){page--;render();}});
 if(next)next.addEventListener('click',()=>{if(page<Math.ceil(filtered.length/pageSize)){page++;render();}});
 render();
});
</script>
@endsection
