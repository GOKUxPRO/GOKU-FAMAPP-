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
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/landing.css">
  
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
    /* 🔥 MODAL STYLES */
    .modal-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(8px); z-index: 9999; display: none; opacity: 0; transition: opacity 0.3s; justify-content: center; align-items: center; padding: 20px;}
    .modal-overlay.active { display: flex; opacity: 1; }
    .modal-content { background: #1e293b; border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; max-width: 500px; width: 100%; padding: 30px; box-shadow: 0 25px 50px rgba(0,0,0,0.5); transform: scale(0.9); transition: transform 0.3s; max-height: 90vh; overflow-y: auto;}
    .modal-overlay.active .modal-content { transform: scale(1); }
    .modal-content h2 { color: #fff; margin-top: 0; margin-bottom: 5px; font-size: 24px;}
    .modal-content p { color: #94a3b8; font-size: 14px; margin-bottom: 20px;}
    .modal-input { width: 100%; padding: 14px; margin-bottom: 15px; background: #0f172a; border: 1px solid #334155; border-radius: 10px; color: #fff; font-family: inherit; font-size: 14px; outline: none; transition: 0.2s;}
    .modal-input:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1);}
    .modal-label { display: block; color: #cbd5e1; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
    .modal-btn { width: 100%; padding: 14px; background: #3b82f6; color: #fff; border: none; border-radius: 10px; font-weight: 700; font-size: 15px; cursor: pointer; transition: 0.2s; display: flex; justify-content: center; align-items: center; gap: 8px;}
    .modal-btn:hover { background: #2563eb; }
    .modal-btn:disabled { opacity: 0.6; cursor: not-allowed;}
    .modal-btn-green { background: #10b981; }
    .modal-btn-green:hover { background: #059669; }
    .modal-close { position: absolute; top: 15px; right: 15px; background: rgba(255,255,255,0.1); border: none; color: #fff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; justify-content: center; align-items: center;}
    
    .api-key-box { background: #0f172a; color: #4ade80; padding: 15px; border-radius: 10px; font-family: monospace; font-size: 13px; text-align: center; word-break: break-all; border: 1px dashed #475569; margin-bottom: 15px; }
    .link-result { background: rgba(16,185,129,0.1); border: 1px solid #10b981; padding: 10px; border-radius: 8px; margin-top: 10px; display: none; }
    .link-url { color: #34d399; font-family: monospace; font-size: 12px; word-break: break-all; display: block; margin-bottom: 8px;}
    
    /* 🔥 FOOTER FIX (Remove empty space) */
    .foot-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 20px; align-items: start; }
    @media (max-width: 768px) {
        .foot-grid { grid-template-columns: 1fr 1fr; gap: 30px; }
        .foot-brand { grid-column: 1 / -1; margin-bottom: 10px;}
        .foot-col { margin-bottom: 0; }
    }
    
    .spinner { border: 3px solid rgba(255,255,255,0.3); border-top: 3px solid #fff; border-radius: 50%; width: 18px; height: 18px; animation: spin 1s linear infinite; }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
  </style>
</head>
<body>

<!-- ================= NAV ================= -->
<header class="nav">
  <div class="shell nav-inner">
    <a class="brand" href="index.php" style="display: flex; align-items: center; text-decoration: none;">
      <img src="assets/images/logo.png" alt="FamGateway" style="height: 32px; width: auto; max-width: 160px; object-fit: contain;">
    </a>
    
    <ul class="links">
      <li><a href="#flow">How it works</a></li>
      <li><a href="#api">API</a></li>
      <li><a href="#features">Features</a></li>
    </ul>
    
    <div class="nav-actions" style="display: flex; align-items: center; gap: 15px;">
      <?php if ($user): ?>
        <!-- 🔥 Opens Settings Modal instead of new page -->
        <button onclick="openDashboardModal()" style="background: #3b82f6; color: white; border: none; padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; white-space: nowrap;">Dashboard</button>
        <div class="user-profile" style="display: flex; align-items: center; gap: 10px;">
          <?php if (!empty($user['picture'])): ?>
            <img src="<?= htmlspecialchars($user['picture']) ?>" alt="Profile" style="width: 34px; height: 34px; border-radius: 50%; border: 2px solid #3b82f6;">
          <?php endif; ?>
          <button onclick="logout()" style="background: #ef4444; color: white; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; font-family: inherit; white-space: nowrap;">Logout</button>
        </div>
      <?php else: ?>
        <!-- 🔥 Sign in and Get API key both open the Login Modal -->
        <button onclick="openLoginModal()" class="login" style="background: none; border: none; color: inherit; font-family: inherit; cursor: pointer; font-weight: 600; font-size: 13px; white-space: nowrap;">Sign in</button>
        <button onclick="openLoginModal()" class="nav-cta" style="white-space: nowrap; border: none; cursor: pointer; font-family: inherit;">Get API key <span>↗</span></button>
      <?php endif; ?>
    </div>

    <button class="menu" aria-label="Menu" onclick="toggleMobileNav()">
      <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
  </div>
</header>

<!-- Mobile Nav -->
<nav id="mobile-nav" class="mobile-nav">
  <a href="#flow">How it works</a>
  <a href="#api">API</a>
  <a href="#features">Features</a>
  <div class="mobile-menu-actions">
    <?php if ($user): ?>
      <button onclick="openDashboardModal(); closeMobileNav();" class="mobile-login" style="background:#3b82f6; color:white; margin-bottom: 5px; border: none; width: 100%; text-align: left; padding: 15px;">Dashboard</button>
      <button onclick="logout(); closeMobileNav();" class="mobile-login" style="background:#ef4444; color:white; border: none; width: 100%; text-align: left; padding: 15px;">Logout</button>
    <?php else: ?>
      <button onclick="openLoginModal(); closeMobileNav();" class="mobile-register" style="border: none; width: 100%; text-align: left; padding: 15px;">Register / Login</button>
    <?php endif; ?>
  </div>
</nav>
<div id="mobile-overlay" class="mobile-overlay" onclick="closeMobileNav()"></div>

<main>

<!-- ================= HERO ================= -->
<section class="hero">
  <div class="shell hero-grid">
    <div>
      <div class="hero-eyebrow-wrap">
        <div class="eyebrow">
          <svg class="hero-fampay-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
          Automated UPI Verification
        </div>
      </div>
      <div class="hero-h1-wrap">
        <h1 style="font-size:clamp(40px,5vw,68px);">Know when <em>UPI payments</em> arrive.</h1>
      </div>
      <div class="hero-copy-wrap">
        <p class="hero-copy">
          FamGateway reads your FamApp payment emails via IMAP, extracts the UTR and amount, stores everything in Firebase, and triggers webhooks to your server — automatically.
        </p>
      </div>
      <div class="hero-actions-wrap">
        <div class="hero-actions">
          <?php if ($user): ?>
             <button onclick="openDashboardModal()" class="primary" style="border: none; cursor: pointer; font-family: inherit;">Go to Dashboard <span>→</span></button>
          <?php else: ?>
             <button onclick="openLoginModal()" class="primary" style="border: none; cursor: pointer; font-family: inherit;">Create an account <span>→</span></button>
          <?php endif; ?>
          <a class="secondary" href="#api">Read the API <span>↗</span></a>
        </div>
      </div>
    </div>

    <div class="hero-visual">
      <div class="hero-card-wrap">
        <div class="product">
          <div class="product-head">
            <div class="dots"><i></i><i></i><i></i></div>
            <span>checkout</span>
            <span>LIVE</span>
          </div>
          <div class="product-main">
            <div class="gateway-brand">
              <div class="gateway-mark"><svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></div>
              <div><b>FamGateway</b><small>UPI Verification</small></div>
            </div>
            <div class="product-label">Order total</div>
            <div class="money">₹499 <small>INR</small></div>
            <div class="pay-card">
              <div class="pay-row"><span>Order ID</span><b>order_8H2KQ</b></div>
              <div class="pay-row"><span>QR</span><b>Generated</b></div>
              <div class="pay-row"><span>Verification</span><span class="status"><i></i>Payment received</span></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= API & FLOW (FIXED TEXT) ================= -->
<section id="api" class="section section-dark anim-fade-up">
  <div class="shell integration">
    <div class="anim-slide-left">
      <div class="kicker">API Integration</div>
      <h2>One Endpoint. Clean JSON.</h2>
      <p class="section-intro">Create a payment order securely using your API key. We handle the UPI QR generation and verification.</p>
      <div class="code">
        <div class="code-top"><span>create_order.sh</span><span>copy</span></div>
        <pre><span class="dim"># Create a payment link</span>
<span class="green">POST</span> /api.php?action=create_order
<span class="orange">Content-Type</span>: application/json

{
  <span class="orange">"api_key"</span>: "gk_xxxxxxxx",
  <span class="orange">"amount"</span>: 499
}

<span class="dim"># Response</span>
{
  <span class="orange">"success"</span>: true,
  <span class="orange">"order_id"</span>: "ORD123456",
  <span class="orange">"upi_id"</span>: "username@fam",
  <span class="orange">"payee_name"</span>: "Your Brand"
}</pre>
      </div>
    </div>

    <div class="feature-list anim-stagger">
      <div class="feature">
        <span class="feature-num" style="color:#60a5fa;font-weight:800;">01</span>
        <div><h3>Order Creation</h3><p>Generate a unique order ID with amount.</p></div>
        <span class="arrow">↗</span>
      </div>
      <div class="feature">
        <span class="feature-num" style="color:#60a5fa;font-weight:800;">02</span>
        <div><h3>Auto Verification</h3><p>We read the email, match the UTR, and update the order.</p></div>
        <span class="arrow">↗</span>
      </div>
      <div class="feature">
        <span class="feature-num" style="color:#60a5fa;font-weight:800;">03</span>
        <div><h3>Status Check</h3><p>Check if an order is pending, paid, or expired.</p></div>
        <span class="arrow">↗</span>
      </div>
    </div>
  </div>
</section>

<!-- ================= FEATURES ================= -->
<section id="features" class="section section-dark">
  <div class="shell">
    <div style="text-align:center; max-width:600px; margin:0 auto 60px;">
      <div class="kicker" style="margin-bottom:12px; display:inline-block;">What FamGateway does</div>
      <h2 style="font-size:clamp(32px,5vw,48px); margin-bottom:20px; letter-spacing:-1px;">Only the features that actually work.</h2>
      <p class="section-intro" style="font-size:17px; line-height:1.6; margin:0 auto;">No fake metrics. No buzzwords. Every feature below is running in production.</p>
    </div>

    <div class="anim-stagger" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:24px;">
      <div style="background:var(--ink-2); padding:28px; border-radius:20px; border:1px solid rgba(255,255,255,.1);">
        <div style="width:44px;height:44px;background:rgba(59,130,246,.15);color:#60a5fa;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:18px;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        </div>
        <h3 style="font-size:17px;color:#fff;margin:0 0 8px;font-weight:700;">Gmail IMAP reading</h3>
        <p style="color:#afc0b4;font-size:14px;line-height:1.6;margin:0;">Reads FamApp payment confirmation emails from your Gmail account.</p>
      </div>
      <div style="background:var(--ink-2); padding:28px; border-radius:20px; border:1px solid rgba(255,255,255,.1);">
        <div style="width:44px;height:44px;background:rgba(34,197,94,.15);color:#4ade80;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:18px;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
        </div>
        <h3 style="font-size:17px;color:#fff;margin:0 0 8px;font-weight:700;">Email parsing</h3>
        <p style="color:#afc0b4;font-size:14px;line-height:1.6;margin:0;">Extracts amount, UTR, and sender name from FamApp emails using regex.</p>
      </div>
      <div style="background:var(--ink-2); padding:28px; border-radius:20px; border:1px solid rgba(255,255,255,.1);">
        <div style="width:44px;height:44px;background:rgba(244,63,94,.15);color:#fb7185;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:18px;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
        </div>
        <h3 style="font-size:17px;color:#fff;margin:0 0 8px;font-weight:700;">Firebase storage</h3>
        <p style="color:#afc0b4;font-size:14px;line-height:1.6;margin:0;">Every verified payment is written to Firebase Realtime Database.</p>
      </div>
    </div>
  </div>
</section>

</main>

<!-- ================= FOOTER (FIXED SPACING) ================= -->
<footer>
  <div class="shell">
    <div class="foot-grid">
      <div class="foot-brand">
        <a class="brand" href="index.php" style="display: flex; align-items: center; text-decoration: none; margin-bottom: 15px;">
          <img src="assets/images/logo.png" alt="FamGateway" style="height: 28px; width: auto; max-width: 140px; object-fit: contain;">
        </a>
        <p>Automated UPI payment verification for developers. Reads FamApp emails, verifies UTRs, fires webhooks.</p>
      </div>
      <div class="foot-col">
        <b>Product</b>
        <a href="#flow">How it works</a>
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
    <div class="legal" style="margin-top: 40px; text-align: center;">
      <span>© 2025 FamGateway. Built for developers.</span>
    </div>
  </div>
</footer>

<!-- 🔥 LOGIN MODAL -->
<div id="loginModal" class="modal-overlay">
  <div class="modal-content" style="text-align: center; position: relative;">
    <button class="modal-close" onclick="closeLoginModal()">✕</button>
    <div style="width: 60px; height: 60px; background: rgba(59,130,246,0.2); border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; color: #60a5fa;">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
    </div>
    <h2>Welcome Back</h2>
    <p>Sign in with Google to access your dashboard, generate API keys, and connect your Gmail.</p>
    
    <button id="googleLoginBtn" onclick="doGoogleLogin()" class="modal-btn" style="background: #fff; color: #111; margin-top: 10px;">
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

<!-- 🔥 DASHBOARD & SETTINGS MODAL -->
<?php if ($user): ?>
<div id="dashboardModal" class="modal-overlay">
  <div class="modal-content" style="position: relative;">
    <button class="modal-close" onclick="closeDashboardModal()">✕</button>
    <h2>Dashboard</h2>
    <p>Manage your connection, API keys, and payment links.</p>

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

    <hr style="border-color: #334155; margin: 25px 0;">

    <label class="modal-label">Your API Key</label>
    <div class="api-key-box" id="apiKeyContainer"><?= $apiKey ? htmlspecialchars($apiKey) : 'Not generated yet' ?></div>
    <button type="button" id="genKeyBtn" class="modal-btn modal-btn-green" style="margin-bottom: 10px;"><?= $apiKey ? 'Generate New Key' : 'Generate API Key' ?></button>
    <button type="button" onclick="copyKey()" class="modal-btn" style="background: rgba(255,255,255,0.1);">Copy API Key</button>

    <hr style="border-color: #334155; margin: 25px 0;">

    <label class="modal-label">Create Payment Link</label>
    <div style="display: flex; gap: 10px;">
      <input type="number" id="linkAmount" class="modal-input" style="margin-bottom: 0;" placeholder="Amount (₹)" min="1" step="1">
      <button type="button" id="genLinkBtn" class="modal-btn modal-btn-green" style="width: auto; padding: 0 20px;">Gen</button>
    </div>
    <div id="linkResult" class="link-result">
      <span class="link-url" id="generatedLink"></span>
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

  // Mobile Nav
  function toggleMobileNav() {
    const nav = document.getElementById('mobile-nav');
    const overlay = document.getElementById('mobile-overlay');
    const open = nav.classList.toggle('open');
    overlay.classList.toggle('open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  }
  function closeMobileNav() {
    document.getElementById('mobile-nav').classList.remove('open');
    document.getElementById('mobile-overlay').classList.remove('open');
    document.body.style.overflow = '';
  }

  // Scroll animations
  const animObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        animObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  document.querySelectorAll('.anim-fade-up, .anim-fade-in, .anim-slide-left, .anim-slide-right, .anim-stagger').forEach(el => animObserver.observe(el));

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
      btn.innerHTML = '<div class="spinner"></div> Saving...'; btn.disabled = true;
      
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
      } finally { btn.innerHTML = 'Save Settings'; btn.disabled = false; }
  });

  // Generate API Key
  document.getElementById('genKeyBtn').addEventListener('click', async () => {
      if(!confirm('Are you sure? The old API key will stop working.')) return;
      const btn = document.getElementById('genKeyBtn');
      btn.innerHTML = '<div class="spinner"></div>...'; btn.disabled = true;
      try {
          const res = await fetch('/api/generate_key.php', { method: 'POST' });
          const data = await res.json();
          if(data.ok) {
              document.getElementById('apiKeyContainer').textContent = data.api_key;
              window.location.reload(); 
          } else { alert('Error: ' + data.error); }
      } catch(e) { alert('Failed to generate key'); } finally { btn.innerHTML = 'Generate New Key'; btn.disabled = false; }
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
      btn.innerHTML = '<div class="spinner"></div>'; btn.disabled = true;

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
      } catch(e) { alert('Network error.'); } finally { btn.innerHTML = 'Gen'; btn.disabled = false; }
  });

  function copyPaymentLink() {
      const link = document.getElementById('generatedLink').textContent.trim();
      if(link) { navigator.clipboard.writeText(link); showToast(); }
  }
  <?php endif; ?>
</script>

</body>
</html>
