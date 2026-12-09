<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101a35">
    <title>ResellNom — Client Portal</title>
    <meta name="description" content="Manage your ResellNom hosting, domains, invoices and support from one secure client portal.">
    <style>
        :root{color-scheme:light;--navy:#101a35;--muted:#64718a;--orange:#f16b35;--line:#e8edf4}
        *{box-sizing:border-box}body{margin:0;background:#f7f9fc;color:var(--navy);font:15px/1.6 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        a{color:inherit}.topbar{height:76px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center}
        .nav{width:min(1160px,calc(100% - 40px));margin:auto;display:flex;align-items:center;justify-content:space-between;gap:20px}
        .brand{display:flex;align-items:center;gap:11px;text-decoration:none;font-size:21px;font-weight:900;letter-spacing:-.7px}.mark{width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:var(--orange);color:white;font-size:21px}.brand em{font-style:normal;color:var(--orange)}
        .nav-actions{display:flex;align-items:center;gap:10px}.btn{min-height:44px;padding:0 18px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;font-weight:800;transition:.18s ease}.btn:hover{transform:translateY(-1px)}.btn-outline{border:1px solid #dce3ed;background:#fff}.btn-primary{background:var(--orange);color:#fff;box-shadow:0 8px 20px #f16b3530}
        main{overflow:hidden}.hero{width:min(1160px,calc(100% - 40px));margin:0 auto;padding:88px 0 76px;display:grid;grid-template-columns:1.08fr .92fr;align-items:center;gap:55px;min-height:570px}
        .eyebrow{display:inline-flex;align-items:center;gap:8px;color:#d85b2b;background:#fff0e9;border:1px solid #ffdfd1;border-radius:999px;padding:7px 12px;font-size:11px;font-weight:900;letter-spacing:1.2px;text-transform:uppercase}
        h1{font-size:clamp(40px,5.5vw,66px);line-height:1.06;letter-spacing:-2.7px;margin:22px 0 18px;max-width:650px}h1 span{color:var(--orange)}.lead{max-width:570px;color:var(--muted);font-size:17px;line-height:1.8;margin:0}
        .hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:30px}.hero-actions .btn{min-height:52px;padding:0 23px}.trust{display:flex;align-items:center;gap:10px;margin-top:25px;color:#7a869a;font-size:12px}.trust-icon{width:25px;height:25px;border-radius:50%;background:#e7f6ef;color:#16865b;display:grid;place-items:center;font-weight:900}
        .visual{position:relative;min-height:360px;display:grid;place-items:center}.orb{position:absolute;width:330px;height:330px;border-radius:50%;background:linear-gradient(140deg,#fff0e8,#eaf0ff);filter:blur(1px)}
        .panel{position:relative;width:min(100%,430px);background:#fff;border:1px solid #e6ebf3;border-radius:20px;padding:23px;box-shadow:0 28px 80px #17244016;transform:rotate(1.5deg)}
        .panel-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px}.panel-title{font-weight:900;font-size:16px}.status{font-size:10px;color:#16865b;background:#eaf8f1;border-radius:99px;padding:5px 9px;font-weight:850}
        .balance{border-radius:15px;background:linear-gradient(135deg,#111d3a,#263b67);padding:20px;color:#fff}.balance small{color:#c4cde0}.balance strong{display:block;font-size:29px;letter-spacing:-1px;margin-top:5px}.balance-foot{display:flex;justify-content:space-between;color:#d4dced;font-size:11px;margin-top:14px}
        .tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:14px}.tile{border:1px solid #edf0f5;border-radius:12px;padding:13px 9px;text-align:center}.tile b{display:block;font-size:18px}.tile small{color:#7b8799;font-size:10px}
        .features{background:#fff;border-top:1px solid var(--line);padding:55px 20px 64px}.feature-inner{width:min(1160px,100%);margin:auto}.feature-heading{text-align:center;margin-bottom:28px}.feature-heading h2{font-size:27px;letter-spacing:-.8px;margin:0 0 6px}.feature-heading p{margin:0;color:var(--muted)}
        .feature-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}.feature{border:1px solid var(--line);border-radius:15px;padding:19px;background:#fff}.feature-icon{width:38px;height:38px;border-radius:11px;background:#fff0e9;color:#e35f2c;display:grid;place-items:center;font-size:18px}.feature h3{font-size:14px;margin:12px 0 4px}.feature p{font-size:12px;color:var(--muted);margin:0}
        footer{padding:22px 20px;text-align:center;color:#8994a7;font-size:12px}
        @media(max-width:850px){.hero{grid-template-columns:1fr;gap:20px;padding:62px 0 55px}.visual{min-height:330px}.feature-grid{grid-template-columns:repeat(2,1fr)}h1{max-width:720px}}
        @media(max-width:520px){.topbar{height:68px}.nav{width:calc(100% - 28px)}.brand{font-size:18px}.mark{width:34px;height:34px}.nav-actions{gap:7px}.btn{min-height:40px;padding:0 12px;font-size:12px}.hero{width:calc(100% - 32px);padding:48px 0 42px}h1{font-size:42px;letter-spacing:-1.8px}.lead{font-size:15px}.hero-actions{display:grid;grid-template-columns:1fr 1fr}.hero-actions .btn{padding:0 10px;font-size:13px}.visual{min-height:290px}.orb{width:260px;height:260px}.panel{padding:16px}.balance strong{font-size:25px}.feature-grid{gap:9px}.feature{padding:14px}.feature-heading h2{font-size:23px}}
    </style>
</head>
<body>
<header class="topbar">
    <nav class="nav" aria-label="Main navigation">
        <a class="brand" href="/"><span class="mark">R</span><span>Resell<em>Nom</em></span></a>
        <div class="nav-actions">
            <a class="btn btn-outline" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php">Login</a>
            <a class="btn btn-primary" href="{{ rtrim(config('whmcs.base_url'), '/') }}/register.php">Register</a>
        </div>
    </nav>
</header>
<main>
    <section class="hero">
        <div>
            <span class="eyebrow">✦ ResellNom Client Portal</span>
            <h1>Your services.<br><span>One simple</span> dashboard.</h1>
            <p class="lead">Manage your hosting, domains, invoices and support in one secure place. Sign in to your ResellNom account or create an account to get started.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="{{ rtrim(config('whmcs.base_url'), '/') }}/clientarea.php">Login to your account&nbsp; →</a>
                <a class="btn btn-outline" href="{{ rtrim(config('whmcs.base_url'), '/') }}/register.php">Create an account</a>
            </div>
            <div class="trust"><span class="trust-icon">✓</span> Secure account access powered by ResellNom and WHMCS.</div>
        </div>
        <div class="visual" aria-label="Illustration of the customer dashboard">
            <div class="orb"></div>
            <div class="panel">
                <div class="panel-head"><span class="panel-title">Account overview</span><span class="status">● Secure portal</span></div>
                <div class="balance"><small>Welcome to your client area</small><strong>Everything in one place</strong><div class="balance-foot"><span>Hosting & domains</span><span>Billing & support</span></div></div>
                <div class="tiles"><div class="tile"><b>⌂</b><small>Services</small></div><div class="tile"><b>▤</b><small>Invoices</small></div><div class="tile"><b>◌</b><small>Support</small></div></div>
            </div>
        </div>
    </section>
    <section class="features">
        <div class="feature-inner">
            <div class="feature-heading"><h2>Manage your account with ease</h2><p>Everything you need to stay in control of your services.</p></div>
            <div class="feature-grid">
                <article class="feature"><span class="feature-icon">⌂</span><h3>Hosting & Services</h3><p>View your active services, plans and service details.</p></article>
                <article class="feature"><span class="feature-icon">◎</span><h3>Domains</h3><p>Keep track of your domains and renewal information.</p></article>
                <article class="feature"><span class="feature-icon">▤</span><h3>Invoices & Payments</h3><p>Review invoices and continue to secure payment.</p></article>
                <article class="feature"><span class="feature-icon">◌</span><h3>Customer Support</h3><p>Get help and follow your support conversations.</p></article>
            </div>
        </div>
    </section>
</main>
<footer>© {{ date('Y') }} ResellNom. All rights reserved.</footer>
</body>
</html>
