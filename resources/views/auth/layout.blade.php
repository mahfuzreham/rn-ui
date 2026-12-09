<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#111d3a">
<title>@yield('title','Account Access') · ResellNom</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(135deg,#f7f9fc,#eef2f8);color:#14203a;font:15px/1.6 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;display:grid;grid-template-rows:auto 1fr auto}
header{height:72px;background:#fff;border-bottom:1px solid #e7ebf2;display:flex;align-items:center;padding:0 max(22px,calc((100% - 1120px)/2))}.brand{display:flex;align-items:center;gap:10px;text-decoration:none;color:#14203a;font-weight:900;font-size:21px}.mark{width:36px;height:36px;border-radius:11px;background:#f16b35;color:white;display:grid;place-items:center}.brand em{font-style:normal;color:#f16b35}
main{width:min(500px,calc(100% - 30px));margin:48px auto;align-self:center}.card{background:#fff;border:1px solid #e6ebf2;border-radius:19px;padding:clamp(23px,5vw,36px);box-shadow:0 20px 60px #16244212}.eyebrow{font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#e2602e;font-weight:900}h1{font-size:30px;letter-spacing:-1px;margin:7px 0 5px} .sub{margin:0 0 23px;color:#718097}
label{display:block;font-size:12px;font-weight:800;color:#39465c;margin:0 0 6px}.field{margin:0 0 15px}input,select{width:100%;height:47px;border:1px solid #dfe5ee;border-radius:9px;padding:0 13px;font:inherit;color:#14203a;background:#fff;outline:none}input:focus,select:focus{border-color:#f16b35;box-shadow:0 0 0 3px #f16b3518}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.btn{width:100%;height:49px;border:0;border-radius:10px;background:#f16b35;color:white;font-weight:900;font-size:14px;cursor:pointer;margin-top:5px}.links{display:flex;justify-content:space-between;gap:12px;margin-top:17px;font-size:12px}.links a{color:#e2602e;text-decoration:none;font-weight:800}.muted{text-align:center;color:#7b8799;font-size:12px;margin:18px 0 0}.alert{background:#fff2ec;border:1px solid #ffd9c9;color:#9d3e1d;padding:11px 13px;border-radius:9px;font-size:13px;margin-bottom:16px}.status{background:#eaf8f1;border:1px solid #cdebdc;color:#176c4d;padding:11px 13px;border-radius:9px;font-size:13px;margin-bottom:16px}.check{display:flex;gap:9px;align-items:flex-start;font-size:12px;color:#637089;margin:5px 0 13px}.check input{width:16px;height:16px;margin:2px 0}.check label{font-weight:500;margin:0}footer{text-align:center;color:#8994a7;font-size:11px;padding:20px}
@media(max-width:520px){main{margin:24px auto}.grid{grid-template-columns:1fr;gap:0}header{height:64px}.links{flex-wrap:wrap}}
</style>
</head>
<body>
<header><a class="brand" href="{{ route('home') }}"><span class="mark">R</span><span>Resell<em>Nom</em></span></a></header>
<main><section class="card">@if(session('status'))<div class="status">{{ session('status') }}</div>@endif @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif @yield('content')</section></main>
<footer>© {{ date('Y') }} ResellNom · Secure customer access</footer>
</body></html>