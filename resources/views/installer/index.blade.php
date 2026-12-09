<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Installation Wizard · ResellNom</title>
    <style>
        :root{color-scheme:light;--ink:#172033;--muted:#68748a;--line:#e4e9f1;--soft:#f5f7fb;--brand:#ef6b35;--brand-dark:#d95320;--green:#16865b;--red:#c53b46;--white:#fff;--shadow:0 18px 55px #15213a12}
        *{box-sizing:border-box}body{margin:0;background:#f3f5f9;color:var(--ink);font:14px/1.55 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .top{height:66px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 max(24px,calc((100% - 1120px)/2))}
        .brand{display:flex;align-items:center;gap:10px;color:var(--ink);text-decoration:none;font-weight:850;font-size:19px;letter-spacing:-.5px}.mark{width:34px;height:34px;display:grid;place-items:center;background:var(--brand);color:#fff;border-radius:10px;font-weight:900}.brand em{font-style:normal;color:var(--brand)}
        .secure{color:var(--muted);font-size:12px;display:flex;gap:7px;align-items:center}.secure b{color:var(--green)}
        .wrap{width:min(1080px,calc(100% - 32px));margin:42px auto 64px}.intro{text-align:center;margin:0 auto 28px;max-width:680px}.eyebrow{color:var(--brand);font-size:11px;font-weight:850;letter-spacing:1.8px;text-transform:uppercase}.intro h1{font-size:30px;letter-spacing:-1px;margin:7px 0}.intro p{color:var(--muted);margin:0}
        .layout{display:grid;grid-template-columns:270px minmax(0,1fr);gap:20px;align-items:start}.side,.panel{background:var(--white);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow)}.side{padding:22px;position:sticky;top:20px}.side h3{font-size:13px;margin:0 0 18px}.steps{list-style:none;padding:0;margin:0}.steps li{display:flex;gap:12px;align-items:flex-start;padding:0 0 22px;position:relative;color:#8993a5;font-size:12px}.steps li:not(:last-child):before{content:"";position:absolute;left:14px;top:30px;height:calc(100% - 20px);width:1px;background:var(--line)}.num{width:29px;height:29px;flex:none;border:1px solid var(--line);border-radius:50%;display:grid;place-items:center;font-weight:800;background:#fff}.steps li.active{color:var(--ink);font-weight:750}.steps li.active .num{background:var(--brand);border-color:var(--brand);color:#fff}.steps li.done .num{background:#e7f6ef;border-color:#c8ead9;color:var(--green)}.steps strong{display:block;font-size:12px;margin:4px 0 2px}.steps small{font-weight:400;color:var(--muted);font-size:11px}.side-note{border-top:1px solid var(--line);padding-top:16px;margin-top:2px;color:var(--muted);font-size:11px}
        .panel{padding:28px}.panel-head{display:flex;justify-content:space-between;gap:15px;align-items:flex-start;border-bottom:1px solid var(--line);padding-bottom:18px;margin-bottom:20px}.panel-head h2{font-size:18px;margin:0 0 4px}.panel-head p{margin:0;color:var(--muted);font-size:12px}.step-tag{white-space:nowrap;border-radius:20px;background:#fff1eb;color:var(--brand-dark);font-weight:800;padding:6px 10px;font-size:11px}
        .checks{display:grid;grid-template-columns:1fr 1fr;gap:9px}.check{display:flex;justify-content:space-between;align-items:center;padding:11px 12px;border:1px solid var(--line);border-radius:9px;font-size:12px;gap:10px}.state{font-size:10px;font-weight:900;letter-spacing:.4px}.pass{color:var(--green)}.fail{color:var(--red)}.hint{font-size:11px;color:var(--muted);margin:12px 0 0}
        .field-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}.field{display:grid;gap:6px;margin:0 0 16px}.field.full{grid-column:1/-1}.field label{font-size:12px;font-weight:750}.field input{width:100%;height:43px;border:1px solid #d8dfeb;border-radius:8px;padding:0 12px;background:#fff;color:var(--ink);font:inherit;outline:none}.field input:focus{border-color:var(--brand);box-shadow:0 0 0 3px #ef6b351c}.field input::placeholder{color:#a0a9b8}.help{font-size:10px;color:var(--muted);margin-top:-2px}.required{color:var(--red)}
        .info{background:#f5f8fc;border:1px solid #e4eaf3;border-radius:10px;padding:13px 14px;color:#526078;font-size:11px;margin:2px 0 18px}.info strong{color:var(--ink)}.info code{font-size:11px;overflow-wrap:anywhere}.alert{border:1px solid #f2c8c9;background:#fff4f4;border-radius:10px;padding:13px 15px;margin-bottom:18px;color:#8f2d36;font-size:12px}.alert ul{margin:6px 0 0;padding-left:18px}
        .actions{display:flex;justify-content:space-between;gap:10px;border-top:1px solid var(--line);padding-top:20px;margin-top:8px}.btn{border:0;border-radius:8px;min-height:42px;padding:0 18px;font-weight:800;font:inherit;cursor:pointer}.btn-primary{background:var(--brand);color:#fff}.btn-primary:hover{background:var(--brand-dark)}.btn-secondary{background:#f0f2f6;color:#39465b}.btn:disabled{opacity:.45;cursor:not-allowed}.step-content[hidden]{display:none!important}.footer{text-align:center;color:#929bad;font-size:11px;margin-top:20px}
        @media(max-width:760px){.layout{grid-template-columns:1fr}.side{position:static;padding:15px}.steps{display:flex;gap:8px}.steps li{flex:1;padding:0;display:block;text-align:center}.steps li:before{display:none}.steps li strong{font-size:10px}.steps li small{display:none}.num{margin:0 auto 5px}.side-note{display:none}.panel{padding:19px}.top{padding:0 16px}.secure span{display:none}.wrap{margin-top:25px}.intro h1{font-size:25px}}
        @media(max-width:520px){.checks,.field-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.panel-head{align-items:center}.intro p{font-size:12px}}
    </style>
</head>
<body>
<header class="top">
    <a class="brand" href="/"><span class="mark">R</span><span>Resell<em>Nom</em></span></a>
    <div class="secure"><b>●</b><span>Secure installation · HTTPS connection</span></div>
</header>
<main class="wrap">
    <section class="intro">
        <div class="eyebrow">Welcome to ResellNom</div>
        <h1>Portal Installation Wizard</h1>
        <p>Let's connect your client portal to WHMCS. This guided setup checks your server and verifies the WHMCS API before saving configuration.</p>
    </section>

    @if ($errors->any())
        <div class="alert" role="alert"><strong>We couldn't complete the setup.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="layout">
        <aside class="side">
            <h3>Installation progress</h3>
            <ol class="steps" id="step-list">
                <li class="active"><span class="num">1</span><span><strong>Requirements</strong><small>Check server readiness</small></span></li>
                <li><span class="num">2</span><span><strong>Portal & WHMCS</strong><small>Enter connection details</small></span></li>
                <li><span class="num">3</span><span><strong>Security</strong><small>Configure SSO secret</small></span></li>
            </ol>
            <div class="side-note">Your customer accounts, services, invoices and payments remain in WHMCS. This installer does not copy billing data or connect directly to the WHMCS database.</div>
        </aside>

        <form class="panel" id="installer-form" method="POST" action="{{ route('installer.install') }}">
            @csrf
            <section class="step-content" data-step="0">
                <div class="panel-head"><div><h2>Server requirements</h2><p>Make sure your hosting environment is ready.</p></div><span class="step-tag">STEP 1 OF 3</span></div>
                <div class="checks">
                    @foreach ($checks as $name => $passed)
                        <div class="check"><span>{{ $name }}</span><strong class="state {{ $passed ? 'pass' : 'fail' }}">{{ $passed ? '✓ PASS' : '✕ FAIL' }}</strong></div>
                    @endforeach
                </div>
                <p class="hint">All requirements must pass. If a check fails, fix the PHP extension, folder permission or .env issue in cPanel Terminal, then refresh this page.</p>
                <div class="field" style="margin-top:22px">
                    <label for="installer_token">One-time installer token <span class="required">*</span></label>
                    <input id="installer_token" name="installer_token" type="password" autocomplete="off" required>
                    <span class="help">Generate from the project root using <code>php artisan portal:installer-token</code>. Keep this token private.</span>
                </div>
                <div class="actions"><span></span><button class="btn btn-primary" type="button" data-next>Continue <span aria-hidden="true">→</span></button></div>
            </section>

            <section class="step-content" data-step="1" hidden>
                <div class="panel-head"><div><h2>Portal & WHMCS connection</h2><p>Enter the public portal URL and your WHMCS API credentials.</p></div><span class="step-tag">STEP 2 OF 3</span></div>
                <div class="field-grid">
                    <div class="field full"><label for="app_url">Client portal URL <span class="required">*</span></label><input id="app_url" name="app_url" type="url" value="{{ old('app_url', 'https://billing.resellnom.com') }}" placeholder="https://billing.resellnom.com" required></div>
                    <div class="field full"><label for="whmcs_base_url">WHMCS backend URL <span class="required">*</span></label><input id="whmcs_base_url" name="whmcs_base_url" type="url" value="{{ old('whmcs_base_url', 'https://my.resellnom.com') }}" placeholder="https://my.resellnom.com" required><span class="help">For security, this installer only accepts the configured WHMCS hostname.</span></div>
                    <div class="field"><label for="whmcs_identifier">WHMCS API Identifier <span class="required">*</span></label><input id="whmcs_identifier" name="whmcs_identifier" type="text" value="{{ old('whmcs_identifier') }}" autocomplete="off" required></div>
                    <div class="field"><label for="whmcs_secret">WHMCS API Secret <span class="required">*</span></label><input id="whmcs_secret" name="whmcs_secret" type="password" autocomplete="new-password" required></div>
                </div>
                <div class="info">
                    <strong>WHMCS API role permissions</strong>
                    <p><b>Required for installer check:</b> <code>GetCurrencies</code></p>
                    <p><b>Read permissions for portal features:</b> <code>GetClientsDetails</code>, <code>GetClientsProducts</code>, <code>GetClientsDomains</code>, <code>GetInvoices</code>, <code>GetInvoice</code>, <code>GetTickets</code>, <code>GetTicket</code>, <code>GetProducts</code>, <code>GetPaymentMethods</code>.</p>
                    <p><b>Write permissions (only if enabling these actions):</b> <code>AddOrder</code>, <code>OpenTicket</code>, <code>AddTicketReply</code>.</p>
                    <p>Restrict the API credential to Server B's outbound IP. Never use an unrestricted administrator credential.</p>
                </div>
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:-5px 0 16px">
                    <button class="btn btn-secondary" type="button" id="check-whmcs-btn" data-url="{{ route('installer.check-whmcs') }}">Check WHMCS API permissions</button>
                    <span id="whmcs-check-status" class="help" role="status">Enter WHMCS URL, Identifier and Secret, then run the check.</span>
                </div>
                <div id="whmcs-check-results" class="checks" aria-live="polite" style="margin-bottom:16px"></div>
                <p class="hint">The automated check tests GetCurrencies, GetProducts and GetPaymentMethods. Client-specific and write actions require a staging client or a controlled test transaction and are listed for manual verification.</p>
                <div class="actions"><button class="btn btn-secondary" type="button" data-prev>← Back</button><button class="btn btn-primary" type="button" data-next>Continue →</button></div>
            </section>

            <section class="step-content" data-step="2" hidden>
                <div class="panel-head"><div><h2>SSO security configuration</h2><p>Create the shared secret used to sign the WHMCS-to-portal SSO handoff.</p></div><span class="step-tag">STEP 3 OF 3</span></div>
                <div class="field">
                    <label for="whmcs_sso_secret">WHMCS ↔ Portal SSO shared secret <span class="required">*</span></label>
                    <input id="whmcs_sso_secret" name="whmcs_sso_secret" type="password" minlength="48" autocomplete="new-password" required>
                    <span class="help">Minimum 48 characters. Use the exact same value in the WHMCS hook's <code>$sharedSecret</code>.</span>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <button class="btn btn-secondary" type="button" id="generate-sso-secret">Generate secure secret</button>
                        <button class="btn btn-secondary" type="button" id="copy-sso-secret">Copy secret</button>
                    </div>
                    <span class="help" id="sso-secret-status" role="status">Generate a secret here or use the PHP command below.</span>
                </div>
                <div class="info"><strong>Terminal command (alternative):</strong><br><code>php -r 'echo bin2hex(random_bytes(48)), PHP_EOL;'</code><br>Run this on your server and paste the output above. Do not send this secret in chat, email or GitHub. Keep a secure backup before completing setup.</div>
                <label style="display:flex;gap:9px;align-items:flex-start;font-size:12px;margin:16px 0"><input type="checkbox" id="confirm-secure" required style="margin-top:3px"><span>I have entered the correct WHMCS API credentials and will keep the API and SSO secrets private.</span></label>
                <div class="actions"><button class="btn btn-secondary" type="button" data-prev>← Back</button><button class="btn btn-primary" id="submit-btn" type="submit">Test WHMCS Connection & Install</button></div>
            </section>
        </form>
    </div>
    <div class="footer">ResellNom Client Portal · WHMCS remains the source of truth for customer and billing data.</div>
</main>
<script>
(function(){
    const sections=[...document.querySelectorAll('.step-content')];
    const items=[...document.querySelectorAll('#step-list li')];
    let current=0;
    function show(index){
        current=Math.max(0,Math.min(index,sections.length-1));
        sections.forEach((section,i)=>section.hidden=i!==current);
        items.forEach((item,i)=>{item.classList.toggle('active',i===current);item.classList.toggle('done',i<current);item.querySelector('.num').textContent=i<current?'✓':String(i+1)});
        const first=sections[current].querySelector('input:not([type=hidden])');
        if(first) first.focus({preventScroll:true});
    }
    document.querySelectorAll('[data-next]').forEach(button=>button.addEventListener('click',()=>{
        const fields=[...sections[current].querySelectorAll('input[required]')];
        const invalid=fields.find(field=>!field.checkValidity());
        if(invalid){invalid.reportValidity();return;}
        show(current+1);
    }));
    document.querySelectorAll('[data-prev]').forEach(button=>button.addEventListener('click',()=>show(current-1)));
    const secretInput=document.getElementById('whmcs_sso_secret');
    const generateSecretButton=document.getElementById('generate-sso-secret');
    const copySecretButton=document.getElementById('copy-sso-secret');
    const secretStatus=document.getElementById('sso-secret-status');
    if(generateSecretButton){
        generateSecretButton.addEventListener('click',()=>{
            if(!window.crypto||!window.crypto.getRandomValues){secretStatus.textContent='Secure random generator unavailable. Use the PHP command shown below.';return;}
            const bytes=new Uint8Array(48);window.crypto.getRandomValues(bytes);
            secretInput.value=Array.from(bytes,byte=>byte.toString(16).padStart(2,'0')).join('');
            secretInput.type='text';
            secretStatus.textContent='Secure 96-character secret generated. Copy it and use the exact same value in the WHMCS hook.';
        });
    }
    if(copySecretButton){
        copySecretButton.addEventListener('click',async()=>{
            if(!secretInput.value){secretStatus.textContent='Generate or enter a secret first.';return;}
            try{await navigator.clipboard.writeText(secretInput.value);secretStatus.textContent='SSO secret copied. Store it securely and paste the same value into the WHMCS hook.';}
            catch(error){secretInput.type='text';secretInput.focus();secretInput.select();secretStatus.textContent='Clipboard access unavailable. Secret selected; copy it manually.';}
        });
    }
    const checkButton=document.getElementById('check-whmcs-btn');
    if(checkButton){
        checkButton.addEventListener('click',async()=>{
            const status=document.getElementById('whmcs-check-status');
            const output=document.getElementById('whmcs-check-results');
            const url=document.getElementById('whmcs_base_url').value;
            const identifier=document.getElementById('whmcs_identifier').value;
            const secret=document.getElementById('whmcs_secret').value;
            if(!url||!identifier||!secret){status.textContent='Enter WHMCS URL, API Identifier and API Secret first.';return;}
            checkButton.disabled=true;status.textContent='Testing WHMCS API permissions…';output.innerHTML='';
            try{
                const response=await fetch(checkButton.dataset.url,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({whmcs_base_url:url,whmcs_identifier:identifier,whmcs_secret:secret})});
                const data=await response.json();
                if(!response.ok) throw new Error(data.message||'Permission check failed.');
                data.results.forEach(item=>{
                    const row=document.createElement('div');row.className='check';
                    const label=document.createElement('span');label.textContent=item.permission+' — '+item.purpose;
                    const result=document.createElement('strong');result.className='state '+(item.status==='pass'?'pass':'fail');result.textContent=item.status.toUpperCase();
                    row.append(label,result);output.append(row);
                });
                status.textContent=data.note||'Permission check completed.';
            }catch(error){status.textContent=error.message||'Unable to test WHMCS API.';}
            finally{checkButton.disabled=false;}
        });
    }
    document.getElementById('installer-form').addEventListener('submit',event=>{
        const fields=[...document.querySelectorAll('#installer-form input[required]')];
        const invalid=fields.find(field=>!field.checkValidity());
        if(invalid){event.preventDefault();const section=invalid.closest('.step-content');show(sections.indexOf(section));invalid.reportValidity();return;}
        const button=document.getElementById('submit-btn');
        button.disabled=true;button.textContent='Testing connection…';
    });
    @if ($errors->any())
        const errorNames=@json(array_keys($errors->messages()));
        const preferred=errorNames.includes('whmcs_sso_secret')?2:(errorNames.some(name=>['app_url','whmcs_base_url','whmcs_identifier','whmcs_secret'].includes(name))?1:0);
        show(preferred);
    @endif
})();
</script>
</body>
</html>
