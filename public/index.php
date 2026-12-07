<?php
require_once __DIR__ . '/../src/auth.php';
$user = current_user();

// Fetch settings if logged in
$settings = [];
$apiKey = '';
$existingGmail = '';
$existingUpi = '';
$existingMerchant = 'GOKUxFAMAAP';

if ($user) {
    $uid = $user['uid'];
    $url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '.json';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $userData = json_decode(curl_exec($ch), true);
    curl_close($ch);
    
    $settings = $userData['settings'] ?? [];
    $apiKey = $userData['api_key'] ?? ($userData['settings']['api_key'] ?? '');
    $existingGmail = $settings['gmail'] ?? ($userData['email'] ?? '');
    $existingUpi = $settings['upi_id'] ?? ($userData['upi_id'] ?? '');
    $existingMerchant = $settings['merchant_name'] ?? ($userData['merchant_name'] ?? 'GOKUxFAMAAP');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FamGateway — Automated UPI Payment Verification</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- 🔥 Firebase SDK -->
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
            if (data.ok) { window.location.reload(); } 
            else { alert("Login failed: " + data.error); if(btn) btn.innerText = "Continue with Google"; }
        } catch (error) {
            alert("Google Login Error: " + error.message);
            if(btn) btn.innerText = "Continue with Google";
        }
    }
  </script>

  <style>
    :root {
      --bg: #f8fafc;
      --text: #0f172a;
      --muted: #64748b;
      --primary: #2563eb;
      --primary-hover: #1d4ed8;
      --border: #e2e8f0;
      --card-bg: #ffffff;
      --accent: #ff8a00;
    }
    * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
    body { background: var(--bg); color: var(--text); min-height: 100vh; overflow-x: hidden; }
    a { text-decoration: none; color: inherit; }
    
    /* Background Gradients */
    .bg-glow { position: fixed; width: 600px; height: 600px; background: radial-gradient(circle, rgba(37,99,235,0.08) 0%, transparent 70%); top: -200px; right: -200px; z-index: -1; pointer-events: none; }
    .bg-glow-2 { position: fixed; width: 500px; height: 500px; background: radial-gradient(circle, rgba(255,138,0,0.05) 0%, transparent 70%); bottom: -100px; left: -100px; z-index: -1; pointer-events: none; }

    /* Navbar */
    .nav { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 100; }
    .nav-inner { display: flex; justify-content: space-between; align-items: center; height: 70px; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
    .brand img { height: 35px; }
    .links { display: flex; gap: 30px; list-style: none; font-weight: 600; font-size: 14px; color: var(--muted); }
    .links a:hover { color: var(--primary); }
    
    .btn { padding: 10px 20px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; transition: 0.2s; border: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-family: inherit; -webkit-tap-highlight-color: transparent;}
    .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
    .btn-primary:hover { background: var(--primary-hover); transform: translateY(-2px); }
    .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .btn-outline:hover { background: #f1f5f9; }
    
    /* Hero Section */
    .hero { max-width: 1200px; margin: 80px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
    .hero-text h1 { font-size: 54px; font-weight: 800; line-height: 1.1; margin-bottom: 20px; letter-spacing: -1.5px; }
    .hero-text h1 span { color: var(--primary); position: relative; display: inline-block; }
    .hero-text h1 span::after { content: ''; position: absolute; width: 100%; height: 8px; background: rgba(37,99,235,0.2); bottom: 5px; left: 0; z-index: -1; }
    .hero-text p { font-size: 18px; color: var(--muted); margin-bottom: 30px; line-height: 1.6; max-width: 480px; }
    .hero-badges { display: flex; gap: 15px; margin-top: 30px; }
    .badge { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: #166534; background: #dcfce7; padding: 6px 12px; border-radius: 20px; }
    
    /* 🔥 NEW: Real Checkout Mockup UI */
    .hero-mockup { position: relative; animation: floatMockup 6s ease-in-out infinite; perspective: 1000px; }
    .mockup-card { 
        background: #fff; border-radius: 20px; width: 100%; max-width: 380px; margin: 0 auto; 
        border: 1px solid var(--border); box-shadow: 0 25px 50px rgba(0,0,0,0.08); overflow: hidden;
        transform: rotateY(-5deg) rotateX(5deg); transition: transform 0.5s ease;
    }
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
    
    /* Fixed QR Mockup */
    .mockup-qr { 
        width: 140px; height: 140px; margin: 0 auto 15px; 
        border: 2px dashed #cbd5e1; border-radius: 12px; 
        padding: 10px; position: relative; background: #fff;
    }
    .mockup-qr svg { width: 100%; height: 100%; }
    .mockup-qr-logo { 
        position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); 
        background: #fff; padding: 3px; border-radius: 6px; 
        width: 30px !important; height: auto !important; 
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .mockup-scan-text { font-size: 10px; color: var(--primary); font-weight: 700; letter-spacing: 1px; margin-bottom: 15px; }
    
    .mockup-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #f8fafc; padding: 12px; border-radius: 10px; border: 1px solid var(--border); margin-bottom: 15px; text-align: left; }
    .mockup-grid-item span { display: block; font-size: 9px; color: var(--muted); font-weight: 700; text-transform: uppercase; }
    .mockup-grid-item b { font-size: 12px; color: var(--text); }
    .mockup-timer { color: var(--primary); background: #e0f2fe; padding: 2px 6px; border-radius: 4px; font-size: 10px; display: inline-flex; align-items: center; gap: 3px; }
    
    .mockup-input { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; margin-bottom: 10px; text-align: left; color: #94a3b8; background: #fff;}
    
    /* Fixed Button Overlay */
    .mockup-btn { 
        width: 100%; padding: 12px; background: var(--primary); color: #fff; 
        border: none; border-radius: 8px; font-weight: 700; font-size: 14px; 
        display: flex; justify-content: center; align-items: center; gap: 6px; 
        box-shadow: 0 4px 10px rgba(37,99,235,0.2); 
        -webkit-tap-highlight-color: transparent; outline: none; cursor: default;
    }

    @keyframes floatMockup { 0% { transform: translateY(0px); } 50% { transform: translateY(-15px); } 100% { transform: translateY(0px); } }

    /* API Section */
    .section { padding: 80px 20px; max-width: 1200px; margin: 0 auto; }
    .section-title { text-align: center; font-size: 36px; font-weight: 800; margin-bottom: 15px; letter-spacing: -1px; }
    .section-subtitle { text-align: center; color: var(--muted); font-size: 16px; margin-bottom: 50px; }
    
    .api-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 30px; }
    .code-box { background: #0f172a; border-radius: 16px; padding: 25px; color: #fff; font-family: monospace; font-size: 14px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); position: relative; }
    .code-header { display: flex; justify-content: space-between; color: #94a3b8; font-size: 12px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #334155; }
    .code-box pre { margin: 0; line-height: 1.6; white-space: pre-wrap; }
    .code-blue { color: #60a5fa; }
    .code-orange { color: #f59e0b; }
    .code-green { color: #10b981; }
    .code-dim { color: #64748b; }
    
    .api-features { display: flex; flex-direction: column; gap: 15px; justify-content: center; }
    .api-feature-item { display: flex; gap: 15px; background: #fff; padding: 20px; border-radius: 16px; border: 1px solid var(--border); transition: 0.3s; }
    .api-feature-item:hover { box-shadow: 0 10px 30px rgba(0,0,0,0.05); transform: translateX(5px); border-color: var(--primary); }
    .api-feature-icon { width: 40px; height: 40px; background: #eff6ff; color: var(--primary); border-radius: 10px; display: flex; justify-content: center; align-items: center; font-weight: 800; }
    .api-feature-text h4 { font-size: 16px; margin-bottom: 4px; font-weight: 700; }
    .api-feature-text p { font-size: 13px; color: var(--muted); }

    /* Bento Features Grid */
    .bento-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .bento-card { background: #fff; padding: 30px; border-radius: 20px; border: 1px solid var(--border); transition: 0.3s; }
    .bento-card:hover { transform: translateY(-5px); box-shadow: 0 20px 40px rgba(0,0,0,0.05); border-color: #cbd5e1; }
    .bento-card.large { grid-column: span 2; }
    .bento-icon { width: 45px; height: 45px; background: #f8fafc; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 20px; margin-bottom: 20px; border: 1px solid var(--border);}
    .bento-card h3 { font-size: 18px; font-weight: 800; margin-bottom: 10px; }
    .bento-card p { font-size: 14px; color: var(--muted); line-height: 1.6; }

    /* CTA Section */
    .cta-section { max-width: 1200px; margin: 40px auto 80px; padding: 0 20px; }
    .cta-box { background: linear-gradient(135deg, #0f172a, #1e293b); border-radius: 30px; padding: 60px 40px; text-align: center; color: #fff; position: relative; overflow: hidden; box-shadow: 0 20px 40px rgba(15,23,42,0.2); }
    .cta-box::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(59,130,246,0.2) 0%, transparent 60%); animation: rotateGlow 10s linear infinite; }
    @keyframes rotateGlow { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    .cta-box h2 { font-size: 36px; font-weight: 800; margin-bottom: 15px; position: relative; z-index: 1; }
    .cta-box p { font-size: 16px; color: #cbd5e1; margin-bottom: 30px; position: relative; z-index: 1; }
    .cta-box .btn { position: relative; z-index: 1; font-size: 16px; padding: 14px 30px; }

    /* Footer */
    footer { background: #fff; border-top: 1px solid var(--border); padding: 60px 20px 30px; }
    .foot-grid { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px; }
    .foot-brand p { color: var(--muted); font-size: 14px; margin-top: 15px; line-height: 1.6; max-width: 300px; }
    .foot-col b { display: block; font-size: 14px; font-weight: 800; margin-bottom: 15px; }
    .foot-col a { display: block; font-size: 14px; color: var(--muted); margin-bottom: 10px; transition: 0.2s; }
    .foot-col a:hover { color: var(--primary); }
    .legal { max-width: 1200px; margin: 40px auto 0; padding-top: 20px; border-top: 1px solid var(--border); text-align: center; color: var(--muted); font-size: 13px; }

    /* Modals */
    .modal-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(8px); z-index: 9999; display: none; opacity: 0; transition: opacity 0.3s; justify-content: center; align-items: center; padding: 20px;}
    .modal-overlay.active { display: flex; opacity: 1; }
    .modal-content { background: #fff; border-radius: 24px; max-width: 450px; width: 100%; padding: 30px; box-shadow: 0 25px 50px rgba(0,0,0,0.15); transform: scale(0.95); transition: transform 0.3s; max-height: 90vh; overflow-y: auto; position: relative;}
    .modal-overlay.active .modal-content { transform: scale(1); }
    .modal-close { position: absolute; top: 15px; right: 15px; background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; display: flex; justify-content: center; align-items: center; font-weight: bold; color: var(--muted);}
    
    .modal-input { width: 100%; padding: 14px; margin-bottom: 15px; background: #f8fafc; border: 1px solid var(--border); border-radius: 10px; font-size: 14px; outline: none; font-family: inherit;}
    .modal-input:focus { border-color: var(--primary); background: #fff;}
    .modal-label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; color: var(--text);}
    .modal-btn { width: 100%; padding: 14px; background: var(--primary); color: #fff; border: none; border-radius: 10px; font-weight: 700; font-size: 15px; cursor: pointer; transition: 0.2s; display: flex; justify-content: center; align-items: center; gap: 8px; font-family: inherit;}
    .modal-btn:hover { background: var(--primary-hover); }
    .api-key-box { background: #f1f5f9; color: var(--text); padding: 15px; border-radius: 10px; font-family: monospace; font-size: 13px; text-align: center; word-break: break-all; border: 1px dashed #cbd5e1; margin-bottom: 15px; font-weight: bold;}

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
<body>

<div class="bg-glow"></div>
<div class="bg-glow-2"></div>

<!-- ================= NAV ================= -->
<header class="nav">
  <div class="nav-inner">
    <a class="brand" href="index.php">
      <img src="assets/images/logo.png" alt="FamGateway">
    </a>
    
    <ul class="links">
      <li><a href="#api">API</a></li>
      <li><a href="#features">Features</a></li>
    </ul>
    
    <div class="nav-actions" style="display: flex; align-items: center; gap: 15px;">
      <?php if ($user): ?>
        <button onclick="openDashboardModal()" class="btn btn-outline" style="border: none;">Dashboard</button>
        <button onclick="logout()" class="btn btn-primary" style="background: #ef4444; box-shadow: none;">Logout</button>
      <?php else: ?>
        <button onclick="openLoginModal()" class="btn btn-outline" style="border: none;">Sign in</button>
        <button onclick="openLoginModal()" class="btn btn-primary">Get API key</button>
      <?php endif; ?>
    </div>
  </div>
</header>

<main>

<!-- ================= HERO ================= -->
<section class="hero">
  <div class="hero-text">
    <div class="badge" style="display: inline-flex; margin-bottom: 20px;">⚡ Automated UPI Verification</div>
    <h1>Know when <br><span>UPI payments</span> arrive.</h1>
    <p>FamGateway reads your FamApp payment emails via IMAP, extracts the UTR and amount, stores everything securely, and triggers webhooks to your server — automatically.</p>
    
    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
      <?php if ($user): ?>
        <button onclick="openDashboardModal()" class="btn btn-primary" style="padding: 16px 32px; font-size: 16px;">Go to Dashboard →</button>
      <?php else: ?>
        <button onclick="openLoginModal()" class="btn btn-primary" style="padding: 16px 32px; font-size: 16px;">Start for free →</button>
      <?php endif; ?>
      <a href="#api" class="btn btn-outline" style="padding: 16px 32px; font-size: 16px;">Read API Docs</a>
    </div>
    
    <div class="hero-badges">
      <span class="badge">✓ No Credit Card</span>
      <span class="badge">✓ Instant Setup</span>
    </div>
  </div>

  <!-- 🔥 EXACT CHECKOUT MOCKUP -->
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
        <div class="mockup-merchant">Paying to GOKUxFAMAAP</div>
        
        <!-- 🔥 FIXED: Demo QR + Small UPI Logo -->
        <div class="mockup-qr">
          <svg viewBox="0 0 100 100" style="width: 100%; height: 100%;">
             <!-- Fake QR SVG Pattern -->
             <rect x="5" y="5" width="20" height="20" fill="#0f172a"/><rect x="75" y="5" width="20" height="20" fill="#0f172a"/><rect x="5" y="75" width="20" height="20" fill="#0f172a"/>
             <path d="M35 5 h10 v10 h-10 z M45 15 h10 v10 h-10 z M55 5 h10 v10 h-10 z M35 25 h10 v10 h-10 z M55 25 h10 v10 h-10 z M15 35 h10 v10 h-10 z M35 45 h20 v10 h-20 z M15 55 h10 v10 h-10 z M35 65 h10 v10 h-10 z M55 55 h10 v10 h-10 z M75 35 h10 v10 h-10 z M75 55 h10 v10 h-10 z M65 75 h10 v10 h-10 z M85 75 h10 v10 h-10 z M45 85 h10 v10 h-10 z M75 85 h10 v10 h-10 z" fill="#0f172a"/>
          </svg>
          <img src="assets/images/upi.png" class="mockup-qr-logo" alt="UPI">
        </div>
        
        <div class="mockup-scan-text">SCAN WITH ANY UPI APP</div>
        
        <div class="mockup-grid">
           <div class="mockup-grid-item">
              <span>MERCHANT</span>
              <b>MEET PARMAR</b>
           </div>
           <div class="mockup-grid-item">
              <span>UPI ID</span>
              <b>pmit@fam</b>
           </div>
           <div class="mockup-grid-item">
              <span>EXPIRES IN</span>
              <span class="mockup-timer">⏱ 08:52</span>
           </div>
           <div class="mockup-grid-item">
              <span>ORDER ID</span>
              <b>ORD_B53B86</b>
           </div>
        </div>

        <div class="mockup-input">ENTER UTR / TRANSACTION ID</div>
        
        <!-- 🔥 FIXED: Button no blue overlay -->
        <button class="mockup-btn">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
          Verify Payment
        </button>
      </div>
    </div>
  </div>
</section>

<!-- ================= API INTEGRATION ================= -->
<section id="api" class="section">
  <div class="section-title">One Endpoint. Clean JSON.</div>
  <div class="section-subtitle">Create a payment order securely using your API key. We handle the UPI QR generation and verification.</div>
  
  <div class="api-grid">
    <div class="code-box">
      <div class="code-header">
        <span>create_order.sh</span>
        <span>copy</span>
      </div>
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
        <div class="api-feature-text">
          <h4>Order Creation</h4>
          <p>Generate a unique order ID with amount.</p>
        </div>
      </div>
      <div class="api-feature-item">
        <div class="api-feature-icon">02</div>
        <div class="api-feature-text">
          <h4>Auto Verification</h4>
          <p>We read the email, match the UTR, and update the order.</p>
        </div>
      </div>
      <div class="api-feature-item">
        <div class="api-feature-icon">03</div>
        <div class="api-feature-text">
          <h4>Status Check</h4>
          <p>Check if an order is pending, paid, or expired.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= FEATURES (Bento Grid) ================= -->
<section id="features" class="section" style="padding-top: 20px;">
  <div class="section-title">Only the features that actually work.</div>
  <div class="section-subtitle">No fake metrics. No buzzwords. Every feature below is running in production.</div>

  <div class="bento-grid">
    <div class="bento-card large">
      <div class="bento-icon">📧</div>
      <h3>Gmail IMAP Reading</h3>
      <p>Reads FamApp payment confirmation emails directly from your Gmail account without any manual intervention.</p>
    </div>
    <div class="bento-card">
      <div class="bento-icon">🔍</div>
      <h3>Email Parsing</h3>
      <p>Extracts amount, UTR, and sender name from FamApp emails using highly accurate regex.</p>
    </div>
    <div class="bento-card">
      <div class="bento-icon">🗄️</div>
      <h3>Database Storage</h3>
      <p>Every verified payment is securely written to the Database.</p>
    </div>
    <div class="bento-card large">
      <div class="bento-icon">⚡</div>
      <h3>Instant Webhooks</h3>
      <p>POSTs to your server the moment a payment is verified, with the UTR and transaction details, ensuring your app stays synced in real-time.</p>
    </div>
  </div>
</section>

<!-- 🔥 NEW: DASHBOARD CTA SECTION -->
<section class="cta-section">
  <div class="cta-box">
    <h2>Ready to automate your payments?</h2>
    <p>Access your dashboard to generate API keys, create payment links, and manage your Gmail connection.</p>
    <?php if ($user): ?>
      <button onclick="openDashboardModal()" class="btn btn-primary">Go to Dashboard →</button>
    <?php else: ?>
      <button onclick="openLoginModal()" class="btn btn-primary">Create Free Account →</button>
    <?php endif; ?>
  </div>
</section>

</main>

<!-- ================= FOOTER ================= -->
<footer>
  <div class="foot-grid">
    <div class="foot-brand">
      <a class="brand" href="index.php">
        <img src="assets/images/logo.png" alt="FamGateway" style="height: 30px;">
      </a>
      <p>Automated UPI payment verification for developers. Reads FamApp emails, verifies UTRs, fires webhooks.</p>
    </div>
    <div class="foot-col">
      <b>Product</b>
      <a href="#api">API</a>
      <a href="#features">Features</a>
    </div>
    <div class="foot-col">
      <b>Account</b>
      <?php if ($user): ?>
        <a href="#" onclick="openDashboardModal()">Dashboard</a>
        <a href="#" onclick="logout()">Logout</a>
      <?php else: ?>
        <a href="#" onclick="openLoginModal()">Sign in</a>
      <?php endif; ?>
    </div>
    <div class="foot-col">
      <b>Legal</b>
      <a href="terms.html">Terms</a>
      <a href="privacy.html">Privacy</a>
    </div>
  </div>
  <div class="legal">
    © 2025 FamGateway. Built for developers.
  </div>
</footer>

<!-- 🔥 LOGIN MODAL -->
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

<!-- 🔥 DASHBOARD MODAL -->
<?php if ($user): ?>
<div id="dashboardModal" class="modal-overlay">
  <div class="modal-content">
    <button class="modal-close" onclick="closeDashboardModal()">✕</button>
    <h2 style="font-size: 24px; font-weight: 800; margin-bottom: 5px;">Dashboard</h2>
    <p style="color: var(--muted); font-size: 14px; margin-bottom: 20px;">Manage your connection, API keys, and payment links.</p>

    <form id="connectForm">
      <label class="modal-label">Gmail ID</label>
      <input type="email" id="gmail" class="modal-input" value="<?= htmlspecialchars($existingGmail) ?>" placeholder="name@gmail.com" required>

      <label class="modal-label">Gmail App Password (16 chars)</label>
      <input type="password" id="app_password" class="modal-input" placeholder="Leave blank to keep current">

      <label class="modal-label">FamPay UPI ID</label>
      <input type="text" id="upi_id" class="modal-input" value="<?= htmlspecialchars($existingUpi) ?>" placeholder="name@fam" required>

      <label class="modal-label">Merchant Name</label>
      <input type="text" id="merchant_name" class="modal-input" value="<?= htmlspecialchars($existingMerchant) ?>" placeholder="Your Brand Name" required>

      <button type="submit" id="saveBtn" class="modal-btn">Save Settings</button>
      <div id="statusMsg" style="text-align: center; font-size: 13px; margin-top: 12px; font-weight: 600;"></div>
    </form>

    <hr style="border: none; border-top: 1px solid var(--border); margin: 25px 0;">

    <label class="modal-label">Your API Key</label>
    <div class="api-key-box" id="apiKeyContainer"><?= $apiKey ? htmlspecialchars($apiKey) : 'Not generated yet' ?></div>
    <button type="button" id="genKeyBtn" class="modal-btn" style="background: #10b981; margin-bottom: 10px;"><?= $apiKey ? 'Generate New Key' : 'Generate API Key' ?></button>
    <button type="button" onclick="copyKey()" class="modal-btn" style="background: #f1f5f9; color: var(--text); border: 1px solid var(--border);">Copy API Key</button>

    <hr style="border: none; border-top: 1px solid var(--border); margin: 25px 0;">

    <label class="modal-label">Create Payment Link</label>
    <div style="display: flex; gap: 10px;">
      <input type="number" id="linkAmount" class="modal-input" style="margin-bottom: 0;" placeholder="Amount (₹)" min="1" step="1">
      <button type="button" id="genLinkBtn" class="modal-btn" style="background: #10b981; width: auto; padding: 0 20px;">Gen</button>
    </div>
    <div id="linkResult" style="background: #ecfdf5; border: 1px solid #10b981; padding: 10px; border-radius: 8px; margin-top: 10px; display: none;">
      <span id="generatedLink" style="color: #047857; font-family: monospace; font-size: 12px; word-break: break-all; display: block; margin-bottom: 8px;"></span>
      <button type="button" class="modal-btn" style="padding: 8px; font-size: 12px; background: #10b981;" onclick="copyPaymentLink()">Copy Payment Link</button>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- TOAST -->
<div id="toast" style="visibility: hidden; min-width: 250px; background: #10b981; color: #fff; text-align: center; border-radius: 8px; padding: 12px; position: fixed; z-index: 10000; left: 50%; bottom: 30px; font-size: 14px; font-weight: 600; transform: translateX(-50%); opacity: 0; transition: all 0.3s;">Copied!</div>

<script>
  const existingApiKey = "<?= $apiKey ?>";
  const isLoggedIn = <?= $user ? 'true' : 'false' ?>;

  // Modal Logic
  function openLoginModal() { document.getElementById('loginModal').classList.add('active'); }
  function closeLoginModal() { document.getElementById('loginModal').classList.remove('active'); }
  function openDashboardModal() { if(document.getElementById('dashboardModal')) document.getElementById('dashboardModal').classList.add('active'); }
  function closeDashboardModal() { if(document.getElementById('dashboardModal')) document.getElementById('dashboardModal').classList.remove('active'); }

  function logout() {
    fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/');
  }

  function showToast() {
      const toast = document.getElementById("toast");
      toast.style.visibility = "visible"; toast.style.opacity = "1"; toast.style.bottom = "50px";
      setTimeout(function(){ toast.style.visibility = "hidden"; toast.style.opacity = "0"; toast.style.bottom = "30px"; }, 3000);
  }

  <?php if ($user): ?>
  // Save Settings
  document.getElementById('connectForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = document.getElementById('saveBtn');
      const status = document.getElementById('statusMsg');
      btn.innerText = 'Saving...'; btn.disabled = true;
      
      const data = {
          gmail: document.getElementById('gmail').value,
          app_password: document.getElementById('app_password').value,
          upi_id: document.getElementById('upi_id').value,
          merchant_name: document.getElementById('merchant_name').value
      };

      try {
          const res = await fetch('/api/connect.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
          const result = await res.json();
          if (result.ok) {
              status.style.color = '#10b981'; status.textContent = 'Settings saved successfully!';
              document.getElementById('app_password').value = '';
          } else { throw new Error(result.error || 'Failed to save'); }
      } catch (err) {
          status.style.color = '#ef4444'; status.textContent = err.message;
      } finally { btn.innerText = 'Save Settings'; btn.disabled = false; }
  });

  // Generate API Key
  document.getElementById('genKeyBtn').addEventListener('click', async () => {
      if(!confirm('Are you sure? The old API key will stop working.')) return;
      const btn = document.getElementById('genKeyBtn');
      btn.innerText = 'Generating...'; btn.disabled = true;
      try {
          const res = await fetch('/api/generate_key.php', { method: 'POST' });
          const data = await res.json();
          if(data.ok) {
              document.getElementById('apiKeyContainer').textContent = data.api_key;
              window.location.reload(); 
          } else { alert('Error: ' + data.error); }
      } catch(e) { alert('Failed to generate key'); } finally { btn.innerText = 'Generate New Key'; btn.disabled = false; }
  });

  function copyKey() {
      const key = document.getElementById('apiKeyContainer').textContent.trim();
      if(key && key !== 'Not generated yet') { navigator.clipboard.writeText(key); showToast(); } 
      else { alert('Please generate an API Key first.'); }
  }

  // Payment Link Generator
  document.getElementById('genLinkBtn').addEventListener('click', async () => {
      const amount = document.getElementById('linkAmount').value;
      if(!amount || amount <= 0) return alert('Please enter a valid amount.');
      if(!existingApiKey) return alert('Please generate an API key first.');

      const btn = document.getElementById('genLinkBtn');
      btn.innerText = 'Wait...'; btn.disabled = true;

      try {
          const res = await fetch('api.php?action=create_order', {
              method: 'POST', headers: {'Content-Type': 'application/json'},
              body: JSON.stringify({ api_key: existingApiKey, amount: amount })
          });
          const data = await res.json();

          if(data.success) {
              const payLink = `${window.location.origin}/checkout.php?order_id=${data.order_id}`;
              document.getElementById('generatedLink').textContent = payLink;
              document.getElementById('linkResult').style.display = 'block';
          } else { alert('Error: ' + data.error); }
      } catch(e) { alert('Network error.'); } finally { btn.innerText = 'Gen'; btn.disabled = false; }
  });

  function copyPaymentLink() {
      const link = document.getElementById('generatedLink').textContent.trim();
      if(link) { navigator.clipboard.writeText(link); showToast(); }
  }
  <?php endif; ?>
</script>

</body>
</html>
