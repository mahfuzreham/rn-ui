@extends('layouts.app')
@section('title','My domains')
@section('breadcrumb','My domains')
@section('content')
@php
    $whmcsBase = rtrim(config('whmcs.base_url'), '/');
    $today = now();
@endphp
<div class="portal-page-heading">
    <div><div class="eyebrow">YOUR ONLINE IDENTITY</div><h1 class="page-title">My domains</h1><p class="page-intro">Manage registrations, check renewal dates and keep your domains up to date.</p></div>
    <a class="green-button" href="{{ $whmcsBase }}/cart.php?a=add&domain=register">＋ Order new domain</a>
</div>
<section class="detail-card domain-list-card">
    <div class="domain-toolbar"><div><h2>Domain portfolio</h2><p class="muted">{{ count($domains) }} domain{{ count($domains) === 1 ? '' : 's' }} in your account</p></div><label class="table-search"><span>⌕</span><input id="domainSearch" type="search" placeholder="Type a keyword…" aria-label="Search domains"></label></div>
    @if(($api_errors['domains'] ?? false))
        <div class="empty-state">Domain information is temporarily unavailable. Please refresh the page in a moment.</div>
    @elseif(count($domains))
        <div class="responsive-table-wrap">
            <table class="portal-table" id="domainsTable">
                <thead><tr><th>Domain name</th><th>Pricing</th><th>Registration date</th><th>Next due date</th><th>Status</th><th>Remaining</th><th>Action</th></tr></thead>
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
                        <td><a class="manage-button" href="{{ $whmcsBase }}/clientarea.php?action=domaindetails&id={{ urlencode((string)($domain['id'] ?? $domain['domainid'] ?? '')) }}">Manage</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="table-footer"><span id="domainCount">Showing {{ count($domains) }} domains</span><span>Domain data synced from WHMCS</span></div>
    @else
        <div class="empty-state">You do not have any registered domains yet. Order a domain to get started.</div>
    @endif
</section>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const input=document.getElementById('domainSearch');const table=document.getElementById('domainsTable');if(!input||!table)return;
 const rows=Array.from(table.querySelectorAll('tbody tr'));const count=document.getElementById('domainCount');
 input.addEventListener('input',function(){const q=this.value.trim().toLowerCase();let shown=0;rows.forEach(row=>{const match=row.dataset.domain.includes(q);row.hidden=!match;if(match)shown++;});if(count)count.textContent='Showing '+shown+' of '+rows.length+' domains';});
});
</script>
@endsection
