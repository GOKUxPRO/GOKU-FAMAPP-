<?php
require_once __DIR__ . '/../src/auth.php';
$user = current_user();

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
  
  <!-- 🔥 Open Graph / Facebook -->
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://goku-famapp-production.up.railway.app/">
  <meta property="og:title" content="FamGateway — Automated UPI Payment Verification">
  <meta property="og:description" content="FamGateway reads your FamApp payment emails via IMAP, extracts the UTR, stores everything securely, and triggers webhooks automatically.">
  <meta property="og:image" content="https://goku-famapp-production.up.railway.app/assets/images/logo.png">

  <!-- 🔥 Twitter -->
  <meta property="twitter:card" content="summary_large_image">
  <meta property="twitter:url" content="https://goku-famapp-production.up.railway.app/">
  <meta property="twitter:title" content="FamGateway — Automated UPI Payment Verification">
  <meta property="twitter:description" content="Automate your UPI payments verification with FamGateway.">
  <meta property="twitter:image" content="https://goku-famapp-production.up.railway.app/assets/images/logo.png">

  <!-- 🔥 Fix for Reveal Animations (Blank Screen issue) -->
  <script>document.documentElement.classList.add('js-enabled');</script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-logged-in="<?= $user ? 'true' : 'false' ?>" data-api-key="<?= htmlspecialchars($apiKey) ?>">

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
  <div class="hero-text reveal">
    <div class="badge" style="display: inline-flex; margin-bottom: 20px;">
      <svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
      Automated UPI Verification
    </div>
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
      <span class="badge">
        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg> No Credit Card
      </span>
      <span class="badge">
        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg> Instant Setup
      </span>
    </div>
  </div>

  <div class="hero-mockup reveal" style="transition-delay: 0.2s;">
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
           <div class="mockup-grid-item">
              <span>MERCHANT</span>
              <b>GOKUXFAM</b>
           </div>
           <div class="mockup-grid-item">
              <span>UPI ID</span>
              <b>Goku@fam</b>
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
        
        <button class="mockup-btn">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
          Verify Payment
        </button>
      </div>
    </div>
  </div>
</section>

<!-- ================= API ================= -->
<section id="api" class="section">
  <div class="section-title reveal">One Endpoint. Clean JSON.</div>
  <div class="section-subtitle reveal">Create a payment order securely using your API key. We handle the UPI QR generation and verification.</div>
  
  <div class="api-grid">
    <div class="code-box reveal">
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
      <div class="api-feature-item reveal" style="transition-delay: 0.1s;">
        <div class="api-feature-icon">01</div>
        <div class="api-feature-text">
          <h4>Order Creation</h4>
          <p>Generate a unique order ID with amount.</p>
        </div>
      </div>
      <div class="api-feature-item reveal" style="transition-delay: 0.2s;">
        <div class="api-feature-icon">02</div>
        <div class="api-feature-text">
          <h4>Auto Verification</h4>
          <p>We read the email, match the UTR, and update the order.</p>
        </div>
      </div>
      <div class="api-feature-item reveal" style="transition-delay: 0.3s;">
        <div class="api-feature-icon">03</div>
        <div class="api-feature-text">
          <h4>Status Check</h4>
          <p>Check if an order is pending, paid, or expired.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= FEATURES ================= -->
<section id="features" class="section" style="padding-top: 20px;">
  <div class="section-title reveal">Only the features that actually work.</div>
  <div class="section-subtitle reveal">No fake metrics. No buzzwords. Every feature below is running in production.</div>

  <div class="bento-grid">
    <div class="bento-card large reveal" style="transition-delay: 0.1s;">
      <div class="bento-icon">
        <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
      </div>
      <h3>Gmail IMAP Reading</h3>
      <p>Reads FamApp payment confirmation emails directly from your Gmail account without any manual intervention.</p>
    </div>
    <div class="bento-card reveal" style="transition-delay: 0.2s;">
      <div class="bento-icon">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      </div>
      <h3>Email Parsing</h3>
      <p>Extracts amount, UTR, and sender name from FamApp emails using highly accurate regex.</p>
    </div>
    <div class="bento-card reveal" style="transition-delay: 0.3s;">
      <div class="bento-icon">
        <svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
      </div>
      <h3>Database Storage</h3>
      <p>Every verified payment is securely written to the Database.</p>
    </div>
    <div class="bento-card large reveal" style="transition-delay: 0.4s;">
      <div class="bento-icon">
        <svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
      </div>
      <h3>Instant Webhooks</h3>
      <p>POSTs to your server the moment a payment is verified, with the UTR and transaction details, ensuring your app stays synced in real-time.</p>
    </div>
  </div>
</section>

<!-- ================= CTA ================= -->
<section class="cta-section reveal">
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
      
      <!-- 🔥 SOCIAL LINKS -->
      <div class="social-links">
        <a href="https://instagram.com/wtfmeet12" target="_blank" title="Instagram">
          <svg viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
        </a>
        <a href="https://www.youtube.com/@GOKUXDEV" target="_blank" title="YouTube">
          <svg viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
        </a>
        <a href="https://t.me/+0g_P9fTed-UxZmQ9" target="_blank" title="Telegram">
          <svg viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
        </a>
      </div>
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
      <a href="terms.php">Terms</a>
      <a href="privacy.php">Privacy</a>
    </div>
  </div>
  <div class="legal">
    © 2026 FamGateway. Built for developers.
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

<div id="toast" style="visibility: hidden; min-width: 250px; background: #10b981; color: #fff; text-align: center; border-radius: 8px; padding: 12px; position: fixed; z-index: 10000; left: 50%; bottom: 30px; font-size: 14px; font-weight: 600; transform: translateX(-50%); opacity: 0; transition: all 0.3s;">Copied!</div>

<script type="module" src="assets/js/main.js"></script>

</body>
</html>
