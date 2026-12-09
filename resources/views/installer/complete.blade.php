<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Installation Complete · ResellNom</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f3f5f9;color:#172033;font:15px/1.6 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .top{height:66px;background:#fff;border-bottom:1px solid #e4e9f1;display:flex;align-items:center;padding:0 max(20px,calc((100% - 900px)/2))}
        .brand{display:flex;align-items:center;gap:10px;color:#172033;text-decoration:none;font-weight:850;font-size:19px}.mark{width:34px;height:34px;display:grid;place-items:center;background:#ef6b35;color:#fff;border-radius:10px}.brand em{font-style:normal;color:#ef6b35}
        main{width:min(760px,calc(100% - 30px));margin:54px auto}.card{background:#fff;border:1px solid #e4e9f1;border-radius:18px;padding:clamp(22px,5vw,42px);box-shadow:0 18px 55px #15213a12}
        .success{width:54px;height:54px;border-radius:50%;display:grid;place-items:center;background:#e7f6ef;color:#16865b;font-size:28px;font-weight:900}.eyebrow{margin:22px 0 4px;color:#16865b;font-size:11px;font-weight:850;letter-spacing:1.5px;text-transform:uppercase}h1{font-size:clamp(26px,5vw,34px);letter-spacing:-1px;margin:0 0 8px}p{color:#68748a;margin:0 0 18px}
        .notice{background:#fff8f3;border:1px solid #f7dfd2;border-radius:12px;padding:16px;margin:22px 0}.notice strong{color:#9b431e}.steps{display:grid;gap:14px;margin:22px 0}.step{display:flex;gap:13px;align-items:flex-start}.num{width:28px;height:28px;flex:none;border-radius:50%;display:grid;place-items:center;background:#fff1eb;color:#d95320;font-weight:850;font-size:12px}.step strong{display:block;margin:1px 0 3px}.step p{font-size:13px;margin:0}.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:26px}.btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 17px;border-radius:9px;text-decoration:none;font-weight:800}.primary{background:#ef6b35;color:#fff}.secondary{background:#f0f2f6;color:#39465b}.foot{font-size:12px;text-align:center;margin:18px 0;color:#929bad}
        code{font-size:12px;overflow-wrap:anywhere;background:#f3f5f9;padding:2px 5px;border-radius:5px}
    </style>
</head>
<body>
<header class="top"><a class="brand" href="/"><span class="mark">R</span><span>Resell<em>Nom</em></span></a></header>
<main>
    <section class="card">
        <div class="success" aria-hidden="true">✓</div>
        <div class="eyebrow">Setup saved successfully</div>
        <h1>Your ResellNom Client Portal is installed.</h1>
        <p>Your WHMCS API connection settings and SSO configuration have been saved. The installer is now locked. Customers can sign in through the ResellNom-branded Billing Portal login using their WHMCS credentials. WHMCS remains the source of truth for authentication and billing.</p>
        <div class="notice"><strong>One more step: install the WHMCS portal redirect hook.</strong><p style="margin:6px 0 0">The portal does not automatically install files inside WHMCS. Add the ResellNom portal SSO hook to your WHMCS installation and set its <code>$sharedSecret</code> to the exact same value you entered in this installer. This enables automatic redirect after a successful WHMCS client-area login. Do not share or publish that secret.</p></div>
        <div class="steps">
            <div class="step"><span class="num">1</span><div><strong>Install the WHMCS hook</strong><p>Place the portal SSO hook file in <code>my.resellnom.com/includes/hooks/</code>. Use the repository file <code>whmcs-integration/includes/hooks/resellnom-portal-sso.php</code> and follow <code>docs/WHMCS-SSO.md</code>.</p></div></div>
            <div class="step"><span class="num">2</span><div><strong>Match the shared secret</strong><p>Set the hook's <code>$sharedSecret</code> to the same secret saved during installation. Keep it private on both servers.</p></div></div>
            <div class="step"><span class="num">3</span><div><strong>Test both login paths</strong><p>Use the branded login at <code>billing.resellnom.com/login</code>, then test a successful login at <code>my.resellnom.com/clientarea.php</code> to verify automatic redirect.</p></div></div>
        </div>
        <div class="actions">
            <a class="btn primary" href="https://billing.resellnom.com/login">Open Custom Portal Login</a>
            <a class="btn secondary" href="https://billing.resellnom.com/">Open Client Portal</a>
        </div>
    </section>
    <div class="foot">ResellNom Client Portal · WHMCS remains the source of truth for customer and billing data.</div>
</main>
</body>
</html>
