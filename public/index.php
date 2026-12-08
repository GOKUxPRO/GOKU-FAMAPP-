<?php
require_once __DIR__ . '/../src/auth.php';
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FamGateway - Automated UPI Payment Verification</title>
  
  <!-- 🔥 FAVICON SET TO G.PNG (Force Cache Clear) -->
  <link rel="icon" type="image/png" href="assets/images/G.png?v=4">
  <link rel="shortcut icon" type="image/png" href="assets/images/G.png?v=4">
  <link rel="apple-touch-icon" href="assets/images/G.png?v=4">

  <meta property="og:type" content="website">
  <meta property="og:url" content="https://goku-famapp-production.up.railway.app/">
  <meta property="og:title" content="FamGateway - Automated UPI Payment Verification">
  <meta property="og:description" content="FamGateway reads your FamApp payment emails via IMAP, extracts the UTR, stores everything securely, and triggers webhooks automatically.">
  <meta property="og:image" content="https://goku-famapp-production.up.railway.app/assets/images/logo.png">

  <script>document.documentElement.classList.add('js-enabled');</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <style>
    :root {
      --bg: #f8fafc; --text: #0f172a; --muted: #64748b; --primary: #2563eb; --primary-hover: #1d4ed8; --border: #e2e8f0; --card-bg: #ffffff;
    }
    * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
    body { background: var(--bg); color: var(--text); min-height: 100vh; overflow-x: hidden; }
    a { text-decoration: none; color: inherit; }
    
    .bg-glow { position: fixed; width: 600px; height: 600px; background: radial-gradient(circle, rgba(37,99,235,0.08) 0%, transparent 70%); top: -200px; right: -200px; z-index: -1; pointer-events: none; }
    .bg-glow-2 { position: fixed; width: 500px; height: 500px; background: radial-gradient(circle, rgba(255,138,0,0.05) 0%, transparent 70%); bottom: -100px; left: -100px; z-index: -1; pointer-events: none; }

    .nav { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 100; }
    .nav-inner { display: flex; justify-content: space-between; align-items: center; height: 70px; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
    .brand img { height: 35px; object-fit: contain; }
    .links { display: flex; gap: 30px; list-style: none; font-weight: 600; font-size: 14px; color: var(--muted); }
    .links a:hover { color: var(--primary); }
    
    .btn { padding: 10px 20px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; transition: 0.2s; border: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-family: inherit; }
    .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
    .btn-primary:hover { background: var(--primary-hover); transform: translateY(-2px); }
    .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .btn-outline:hover { background: #f1f5f9; transform: translateY(-2px); }
    
    .hero { max-width: 1200px; margin: 80px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
    .hero-text h1 { font-size: 54px; font-weight: 800; line-height: 1.1; margin-bottom: 20px; letter-spacing: -1.5px; }
    .hero-text h1 span { color: var(--primary); position: relative; display: inline-block; }
    .hero-text h1 span::after { content: ''; position: absolute; width: 100%; height: 8px; background: rgba(37,99,235,0.2); bottom: 5px; left: 0; z-index: -1; }
    .hero-text p { font-size: 18px; color: var(--muted); margin-bottom: 30px; line-height: 1.6; max-width: 480px; }
    .hero-badges { display: flex; gap: 15px; margin-top: 30px; }
    .badge { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: #166534; background: #dcfce7; padding: 6px 12px; border-radius: 20px; }
    .badge svg { width: 14px; height: 14px; fill: currentColor; }

    .hero-mockup { position: relative; animation: floatMockup 6s ease-in-out infinite; perspective: 1000px; }
    .mockup-card { background: #fff; border-radius: 20px; width: 100%; max-width: 380px; margin: 0 auto; border: 1px solid var(--border); box-shadow: 0 25px 50px rgba(0,0,0,0.08); overflow: hidden; transform: rotateY(-5deg) rotateX(5deg); transition: transform 0.5s ease; }
    .hero-mockup:hover .mockup-card { transform: rotateY(0deg) rotateX(0deg); }
    .mockup-header { background: #f8fafc; padding: 15px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .mockup-dots { display: flex; gap: 5px; }
    .mockup-dots span { width: 8px; height: 8px; border-radius: 50%; background: #cbd5e1; }
    .mockup-dots span:first-child { background: #ef4444; }
    .mockup-dots span:nth-child(2) { background: #f59e0b; }
    .mockup-dots span:nth-child(3) { background: #10b981; }
    .mockup-title { font-size: 11px; font-weight: 700; color: #94a3b8; letter-spacing: 1px; }
    .mockup-body { padding: 25px; text-align: center; }
    .mockup-logo { height: 30px; margin-bottom: 15px; }
    .mockup-amount { font-size: 32px; font-weight: 800; color: var(--text); margin-bottom: 5px; }
    .mockup-merchant { font-size: 12px; color: var(--muted); font-weight: 600; margin-bottom: 20px; }
    .mockup-qr { width: 140px; height: 140px; margin: 0 auto 15px; border: 2px dashed #cbd5e1; border-radius: 12px; padding: 10px; position: relative; background: #fff; }
    .mockup-qr svg { width: 100%; height: 100%; }
    .mockup-qr-logo { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #fff; padding: 3px; border-radius: 6px; width: 30px !important; height: auto !important; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .mockup-scan-text { font-size: 10px; color: var(--primary); font-weight: 700; letter-spacing: 1px; margin-bottom: 15px; }
    .mockup-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #f8fafc; padding: 12px; border-radius: 10px; border: 1px solid var(--border); margin-bottom: 15px; text-align: left; }
    .mockup-grid-item span { display: block; font-size: 9px; color: var(--muted); font-weight: 700; text-transform: uppercase; }
    .mockup-grid-item b { font-size: 12px; color: var(--text); }
    .mockup-timer { color: var(--primary); background: #e0f2fe; padding: 2px 6px; border-radius: 4px; font-size: 10px; display: inline-flex; align-items: center; gap: 3px; }
    .mockup-input { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; margin-bottom: 10px; text-align: left; color: #94a3b8; background: #fff;}
    .mockup-btn { width: 100%; padding: 12px; background: var(--primary); color: #fff; border: none; border-radius: 8px; font-weight: 700; font-size: 14px; display: flex; justify-content: center; align-items: center; gap: 6px; box-shadow: 0 4px 10px rgba(37,99,235,0.2); outline: none; cursor: default; }

    @keyframes floatMockup { 0% { transform: translateY(0px); } 50% { transform: translateY(-15px); } 100% { transform: translateY(0px); } }

    .section { padding: 80px 20px; max-width: 1200px; margin: 0 auto; }
    .section-title { text-align: center; font-size: 36px; font-weight: 800; margin-bottom: 15px; letter-spacing: -1px; }
    .section-subtitle { text-align: center; color: var(--muted); font-size: 16px; margin-bottom: 50px; }

    .api-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 30px; }
    .code-box { background: #0f172a; border-radius: 16px; padding: 25px; color: #fff; font-family: monospace; font-size: 14px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
    .code-header { display: flex; justify-content: space-between; color: #94a3b8; font-size: 12px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #334155; }
    .code-box pre { margin: 0; line-height: 1.6; white-space: pre-wrap; }
    .code-blue { color: #60a5fa; } .code-orange { color: #f59e0b; } .code-green { color: #10b981; } .code-dim { color: #64748b; }
    .api-features { display: flex; flex-direction: column; gap: 15px; justify-content: center; }
    .api-feature-item { display: flex; gap: 15px; background: #fff; padding: 20px; border-radius: 16px; border: 1px solid var(--border); transition: 0.3s; }
    .api-feature-item:hover { box-shadow: 0 10px 30px rgba(0,0,0,0.05); transform: translateX(5px); border-color: var(--primary); }
    .api-feature-icon { width: 40px; height: 40px; background: #eff6ff; color: var(--primary); border-radius: 10px; display: flex; justify-content: center; align-items: center; font-weight: 800; }
    .api-feature-text h4 { font-size: 16px; margin-bottom: 4px; font-weight: 700; }
    .api-feature-text p { font-size: 13px; color: var(--muted); }

    .bento-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .bento-card { background: #fff; padding: 30px; border-radius: 20px; border: 1px solid var(--border); transition: 0.3s; }
    .bento-card:hover { transform: translateY(-5px); box-shadow: 0 20px 40px rgba(0,0,0,0.05); border-color: #cbd5e1; }
    .bento-card.large { grid-column: span 2; }
    .bento-icon { width: 45px; height: 45px; background: #f8fafc; border-radius: 12px; display: flex; justify-content: center; align-items: center; margin-bottom: 20px; border: 1px solid var(--border); color: var(--primary);}
    .bento-icon svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;}
    .bento-card h3 { font-size: 18px; font-weight: 800; margin-bottom: 10px; }
    .bento-card p { font-size: 14px; color: var(--muted); line-height: 1.6; }

    .cta-section { max-width: 1200px; margin: 40px auto 80px; padding: 0 20px; }
    .cta-box { background: linear-gradient(135deg, #0f172a, #1e293b); border-radius: 30px; padding: 60px 40px; text-align: center; color: #fff; position: relative; overflow: hidden; box-shadow: 0 20px 40px rgba(15,23,42,0.2); }
    .cta-box::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(59,130,246,0.2) 0%, transparent 60%); animation: rotateGlow 10s linear infinite; }
    @keyframes rotateGlow { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    .cta-box h2 { font-size: 36px; font-weight: 800; margin-bottom: 15px; position: relative; z-index: 1; }
    .cta-box p { font-size: 16px; color: #cbd5e1; margin-bottom: 30px; position: relative; z-index: 1; }
    .cta-box .btn { position: relative; z-index: 1; font-size: 16px; padding: 14px 30px; }

    footer { background: #fff; border-top: 1px solid var(--border); padding: 60px 20px 30px; }
    .foot-grid { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px; }
    .foot-brand p { color: var(--muted); font-size: 14px; margin-top: 15px; line-height: 1.6; max-width: 300px; }
    .social-links { display: flex; gap: 12px; margin-top: 20px; }
    .social-links a { width: 38px; height: 38px; border-radius: 50%; background: #f1f5f9; display: flex; justify-content: center; align-items: center; color: var(--muted); transition: all 0.3s ease; border: 1px solid var(--border); }
    .social-links a:hover { background: var(--primary); color: #fff; border-color: var(--primary); transform: translateY(-3px); }
    .foot-col b { display: block; font-size: 14px; font-weight: 800; margin-bottom: 15px; }
    .foot-col a { display: block; font-size: 14px; color: var(--muted); margin-bottom: 10px; transition: 0.2s; }
    .foot-col a:hover { color: var(--primary); }
    .legal { max-width: 1200px; margin: 40px auto 0; padding-top: 20px; border-top: 1px solid var(--border); text-align: center; color: var(--muted); font-size: 13px; }

    .modal-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(8px); z-index: 9999; display: none; opacity: 0; transition: opacity 0.3s; justify-content: center; align-items: center; padding: 20px;}
    .modal-overlay.active { display: flex; opacity: 1; }
    .modal-content { background: #fff; border-radius: 24px; max-width: 450px; width: 100%; padding: 30px; box-shadow: 0 25px 50px rgba(0,0,0,0.15); transform: scale(0.95); transition: transform 0.3s; max-height: 90vh; overflow-y: auto; position: relative;}
    .modal-overlay.active .modal-content { transform: scale(1); }
    .modal-close { position: absolute; top: 15px; right: 15px; background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; display: flex; justify-content: center; align-items: center; font-weight: bold; color: var(--muted);}
    .modal-btn { width: 100%; padding: 14px; background: var(--primary); color: #fff; border: none; border-radius: 10px; font-weight: 700; font-size: 15px; cursor: pointer; transition: 0.2s; display: flex; justify-content: center; align-items: center; gap: 8px; font-family: inherit;}

    @media (max-width: 900px) {
        .hero { grid-template-columns: 1fr; gap: 40px; text-align: center; }
        .hero-text p { margin: 0 auto 30px; }
        .hero-badges { justify-content: center; }
        .api-grid { grid-template-columns: 1fr; }
        .bento-grid { grid-template-columns: 1fr; }
        .bento-card.large { grid-column: span 1; }
        .foot-grid { grid-template-columns: 1fr 1fr; }
        .foot-brand { grid-column: span 2; }
    }
    @media (max-width: 600px) {
        .nav-inner .links { display: none; }
        .hero-text h1 { font-size: 40px; }
        .foot-grid { grid-template-columns: 1fr; }
        .foot-brand { grid-column: span 1; }
    }
  </style>
</head>
<body data-logged-in="<?= $user ? 'true' : 'false' ?>">

<div class="bg-glow"></div>
<div class="bg-glow-2"></div>

<header class="nav">
  <div class="nav-inner">
    <a class="brand" href="index.php">
      <!-- 🔥 LOGO.PNG (Navbar) -->
      <img src="assets/images/logo.png" alt="FamGateway">
    </a>
    
    <ul class="links">
      <li><a href="javascript:void(0)">API</a></li>
      <li><a href="javascript:void(0)">Features</a></li>
    </ul>
    
    <div class="nav-actions" style="display: flex; align-items: center; gap: 15px;">
      <?php if ($user): ?>
        <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
        <button onclick="logout()" class="btn btn-outline" style="color: #ef4444; border-color: #fca5a5;">Logout</button>
      <?php else: ?>
        <button onclick="openLoginModal()" class="btn btn-outline">Sign in</button>
        <button onclick="openLoginModal()" class="btn btn-primary">Get API key</button>
      <?php endif; ?>
    </div>
  </div>
</header>

<main>
<section class="hero">
  <div class="hero-text">
    <div class="badge" style="display: inline-flex; margin-bottom: 20px;">
      <svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
      Automated UPI Verification
    </div>
    <h1>Know when <br><span>UPI payments</span> arrive.</h1>
    <p>FamGateway reads your FamApp payment emails via IMAP, extracts the UTR and amount, stores everything securely, and triggers webhooks to your server.</p>
    
    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
      <?php if ($user): ?>
        <a href="dashboard.php" class="btn btn-primary" style="padding: 16px 32px; font-size: 16px;">Go to Dashboard</a>
      <?php else: ?>
        <button onclick="openLoginModal()" class="btn btn-primary" style="padding: 16px 32px; font-size: 16px;">Start for free</button>
      <?php endif; ?>
      <a href="javascript:void(0)" class="btn btn-outline" style="padding: 16px 32px; font-size: 16px;">Read API Docs</a>
    </div>
    
    <div class="hero-badges">
      <span class="badge"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg> No Credit Card</span>
      <span class="badge"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg> Instant Setup</span>
    </div>
  </div>

  <div class="hero-mockup">
    <div class="mockup-card">
      <div class="mockup-header">
        <div class="mockup-dots"><span></span><span></span><span></span></div>
        <div class="mockup-title">SECURE CHECKOUT</div>
        <div style="width: 30px;"></div>
      </div>
      
      <div class="mockup-body">
        <img src="assets/images/logo.png" class="mockup-logo" alt="Logo">
        <div style="font-size: 10px; color: #64748b; font-weight: 700; letter-spacing: 0.5px;">ORDER TOTAL</div>
        <div class="mockup-amount">₹10 <span style="font-size: 14px; color: #64748b;">INR</span></div>
        <div class="mockup-merchant">Paying to GOKUXFAM</div>
        
        <div class="mockup-qr">
          <svg viewBox="0 0 100 100">
             <rect x="5" y="5" width="20" height="20" fill="#0f172a"/><rect x="75" y="5" width="20" height="20" fill="#0f172a"/><rect x="5" y="75" width="20" height="20" fill="#0f172a"/>
             <path d="M35 5 h10 v10 h-10 z M45 15 h10 v10 h-10 z M55 5 h10 v10 h-10 z M35 25 h10 v10 h-10 z M55 25 h10 v10 h-10 z M15 35 h10 v10 h-10 z M35 45 h20 v10 h-20 z M15 55 h10 v10 h-10 z M35 65 h10 v10 h-10 z M55 55 h10 v10 h-10 z M75 35 h10 v10 h-10 z M75 55 h10 v10 h-10 z M65 75 h10 v10 h-10 z M85 75 h10 v10 h-10 z M45 85 h10 v10 h-10 z M75 85 h10 v10 h-10 z" fill="#0f172a"/>
          </svg>
          <img src="assets/images/upi.png" class="mockup-qr-logo" alt="UPI">
        </div>
        
        <div class="mockup-scan-text">SCAN WITH ANY UPI APP</div>
        
        <div class="mockup-grid">
           <div class="mockup-grid-item"><span>MERCHANT</span><b>GOKUXFAM</b></div>
           <div class="mockup-grid-item"><span>UPI ID</span><b>Goku@fam</b></div>
           <div class="mockup-grid-item"><span>EXPIRES IN</span><span class="mockup-timer">08:52</span></div>
           <div class="mockup-grid-item"><span>ORDER ID</span><b>ORD_B53B86</b></div>
        </div>

        <div class="mockup-input">ENTER UTR / TRANSACTION ID</div>
        
        <button class="mockup-btn">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
          Verify Payment
        </button>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="section-title">One Endpoint. Clean JSON.</div>
  <div class="section-subtitle">Create a payment order securely using your API key. We handle the UPI QR generation and verification.</div>
  
  <div class="api-grid">
    <div class="code-box">
      <div class="code-header"><span>create_order.sh</span><span>copy</span></div>
      <pre><span class="code-dim"># Create a payment link</span>
<span class="code-blue">POST</span> /api.php?action=create_order
<span class="code-orange">Content-Type</span>: application/json

{
  <span class="code-orange">"api_key"</span>: "gk_xxxxxxxx",
  <span class="code-orange">"amount"</span>: 499
}

<span class="code-dim"># Response</span>
{
  <span class="code-orange">"success"</span>: <span class="code-green">true</span>,
  <span class="code-orange">"order_id"</span>: <span class="code-green">"ORD123456"</span>,
  <span class="code-orange">"upi_id"</span>: <span class="code-green">"username@fam"</span>,
  <span class="code-orange">"payee_name"</span>: <span class="code-green">"Your Brand"</span>
}</pre>
    </div>
    <div class="api-features">
      <div class="api-feature-item">
        <div class="api-feature-icon">01</div>
        <div class="api-feature-text"><h4>Order Creation</h4><p>Generate a unique order ID with amount.</p></div>
      </div>
      <div class="api-feature-item">
        <div class="api-feature-icon">02</div>
        <div class="api-feature-text"><h4>Auto Verification</h4><p>We read the email, match the UTR, and update the order.</p></div>
      </div>
      <div class="api-feature-item">
        <div class="api-feature-icon">03</div>
        <div class="api-feature-text"><h4>Status Check</h4><p>Check if an order is pending, paid, or expired.</p></div>
      </div>
    </div>
  </div>
</section>

<section class="section" style="padding-top: 20px;">
  <div class="section-title">Only the features that actually work.</div>
  <div class="section-subtitle">No fake metrics. No buzzwords. Every feature below is running in production.</div>
  <div class="bento-grid">
    <div class="bento-card large">
      <div class="bento-icon"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
      <h3>Gmail IMAP Reading</h3>
      <p>Reads FamApp payment confirmation emails directly from your Gmail account without any manual intervention.</p>
    </div>
    <div class="bento-card">
      <div class="bento-icon"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></div>
      <h3>Email Parsing</h3>
      <p>Extracts amount, UTR, and sender name from FamApp emails using highly accurate regex.</p>
    </div>
    <div class="bento-card">
      <div class="bento-icon"><svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg></div>
      <h3>Database Storage</h3>
      <p>Every verified payment is securely written to the Database.</p>
    </div>
    <div class="bento-card large">
      <div class="bento-icon"><svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></div>
      <h3>Instant Webhooks</h3>
      <p>POSTs to your server the moment a payment is verified, with the UTR and transaction details, ensuring your app stays synced in real-time.</p>
    </div>
  </div>
</section>

<section class="cta-section">
  <div class="cta-box">
    <h2>Ready to automate your payments?</h2>
    <p>Access your dashboard to generate API keys, create payment links, and manage your Gmail connection.</p>
    <?php if ($user): ?>
      <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
    <?php else: ?>
      <button onclick="openLoginModal()" class="btn btn-primary">Create Free Account</button>
    <?php endif; ?>
  </div>
</section>
</main>

<footer>
  <div class="foot-grid">
    <div class="foot-brand">
      <a class="brand" href="index.php">
        <img src="assets/images/logo.png" alt="FamGateway" style="height: 35px;">
      </a>
      <p>Automated UPI payment verification for developers. Reads FamApp emails, verifies UTRs, fires webhooks.</p>
      <div class="social-links">
        <a href="https://instagram.com/wtfmeet12" target="_blank" title="Instagram"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg></a>
        <a href="https://www.youtube.com/@GOKUXDEV" target="_blank" title="YouTube"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg></a>
        <a href="https://t.me/+0g_P9fTed-UxZmQ9" target="_blank" title="Telegram"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg></a>
      </div>
    </div>
    <div class="foot-col">
      <b>Product</b>
      <a href="javascript:void(0)">API</a>
      <a href="javascript:void(0)">Features</a>
    </div>
    <div class="foot-col">
      <b>Account</b>
      <?php if ($user): ?>
        <a href="dashboard.php">Dashboard</a>
        <a href="javascript:void(0)" onclick="logout()">Logout</a>
      <?php else: ?>
        <a href="javascript:void(0)" onclick="openLoginModal()">Sign in</a>
      <?php endif; ?>
    </div>
    <div class="foot-col">
      <b>Legal</b>
      <a href="terms.php">Terms</a>
      <a href="privacy.php">Privacy</a>
    </div>
  </div>
  <div class="legal">© 2026 FamGateway. Built for developers.</div>
</footer>

<!-- Login Modal -->
<div id="loginModal" class="modal-overlay">
  <div class="modal-content" style="text-align: center;">
    <button class="modal-close" onclick="closeLoginModal()">✕</button>
    <div style="width: 60px; height: 60px; background: #eff6ff; border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; color: var(--primary);">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
    </div>
    <h2 style="font-size: 24px; font-weight: 800; margin-bottom: 10px;">Welcome Back</h2>
    <p style="color: var(--muted); font-size: 14px; margin-bottom: 25px;">Sign in with Google to access your dashboard, generate API keys, and connect your Gmail.</p>
    
    <button id="googleLoginBtn" onclick="doGoogleLogin()" class="modal-btn" style="background: #fff; color: #111; border: 1px solid var(--border); box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
      <svg width="20" height="20" viewBox="0 0 48 48">
        <path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.5 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.3 13.4 17.7 9.5 24 9.5z"/>
        <path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-3.2-.4-4.7H24v9h12.4c-.5 2.9-2.2 5.3-4.6 7l7.2 5.6c4.2-3.9 6.6-9.6 6.6-16.9z"/>
        <path fill="#FBBC05" d="M10.4 28.7c-.5-1.4-.8-2.9-.8-4.7s.3-3.3.8-4.7l-7.8-6.1C1 16.7 0 20.2 0 24s1 7.3 2.6 10.8l7.8-6.1z"/>
        <path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.2-5.6c-2 1.4-4.6 2.2-8.7 2.2-6.3 0-11.7-3.9-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/>
      </svg>
      Continue with Google
    </button>
  </div>
</div>

<!-- Firebase SDK -->
<script type="module">
    import { initializeApp } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-app.js";
    import { getAuth, signInWithPopup, GoogleAuthProvider } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-auth.js";

    const firebaseConfig = {
      apiKey: "AIzaSyAjN66-bg3Wg1HgVjrytPcf4_DOZYNeI18",
      authDomain: "gokuxpro-f5524.web.app",
      databaseURL: "https://gokuxpro-f5524-default-rtdb.firebaseio.com",
      projectId: "gokuxpro-f5524",
      storageBucket: "gokuxpro-f5524.firebasestorage.app",
      messagingSenderId: "604724860346",
      appId: "1:604724860346:web:3070a49d08c5b2d2bcf983"
    };

    const app = initializeApp(firebaseConfig);
    const auth = getAuth(app);
    const provider = new GoogleAuthProvider();

    window.doGoogleLogin = async function() {
        const btn = document.getElementById('googleLoginBtn');
        if(btn) btn.innerText = "Connecting...";
        
        try {
            const result = await signInWithPopup(auth, provider);
            const idToken = await result.user.getIdToken(true);
            
            const response = await fetch("/auth.php", {
                method: "POST", credentials: "same-origin",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ idToken })
            });
            const data = await response.json();
            
            if (data.ok) { 
                window.location.href = "/dashboard.php"; 
            } 
            else { 
                alert("Login failed: " + data.error); 
                if(btn) btn.innerText = "Continue with Google"; 
            }
        } catch (error) {
            alert("Google Login Error: " + error.message);
            if(btn) btn.innerText = "Continue with Google";
        }
    }
</script>

<script>
    function openLoginModal() { document.getElementById('loginModal').classList.add('active'); }
    function closeLoginModal() { document.getElementById('loginModal').classList.remove('active'); }
    function logout() { fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/'); }
</script>

</body>
</html>
