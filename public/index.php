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
  
  <!-- 🔥 FAVICON FIXED PATH -->
  <link rel="icon" type="image/png" href="assets/images/G.png?v=2">

  <meta property="og:type" content="website">
  <meta property="og:url" content="https://goku-famapp-production.up.railway.app/">
  <meta property="og:title" content="FamGateway - Automated UPI Payment Verification">
  <meta property="og:description" content="FamGateway reads your FamApp payment emails via IMAP, extracts the UTR, stores everything securely, and triggers webhooks automatically.">
  <meta property="og:image" content="https://goku-famapp-production.up.railway.app/assets/images/G.png">

  <script>document.documentElement.classList.add('js-enabled');</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <style>
    /* Same CSS as before */
    :root { --bg: #f8fafc; --text: #0f172a; --muted: #64748b; --primary: #2563eb; --primary-hover: #1d4ed8; --border: #e2e8f0; }
    * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
    body { background: var(--bg); color: var(--text); min-height: 100vh; overflow-x: hidden; }
    a { text-decoration: none; color: inherit; }
    .bg-glow { position: fixed; width: 600px; height: 600px; background: radial-gradient(circle, rgba(37,99,235,0.08) 0%, transparent 70%); top: -200px; right: -200px; z-index: -1; pointer-events: none; }
    .bg-glow-2 { position: fixed; width: 500px; height: 500px; background: radial-gradient(circle, rgba(255,138,0,0.05) 0%, transparent 70%); bottom: -100px; left: -100px; z-index: -1; pointer-events: none; }
    .nav { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 100; }
    .nav-inner { display: flex; justify-content: space-between; align-items: center; height: 70px; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
    .brand img { height: 35px; }
    .links { display: flex; gap: 30px; list-style: none; font-weight: 600; font-size: 14px; color: var(--muted); }
    .btn { padding: 10px 20px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; transition: 0.2s; border: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-family: inherit; }
    .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
    .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .hero { max-width: 1200px; margin: 80px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
    .hero-text h1 { font-size: 54px; font-weight: 800; line-height: 1.1; margin-bottom: 20px; letter-spacing: -1.5px; }
    .hero-text h1 span { color: var(--primary); position: relative; display: inline-block; }
    .hero-text p { font-size: 18px; color: var(--muted); margin-bottom: 30px; line-height: 1.6; max-width: 480px; }
    .hero-badges { display: flex; gap: 15px; margin-top: 30px; }
    .badge { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: #166534; background: #dcfce7; padding: 6px 12px; border-radius: 20px; }
    .hero-mockup { position: relative; animation: floatMockup 6s ease-in-out infinite; perspective: 1000px; }
    .mockup-card { background: #fff; border-radius: 20px; width: 100%; max-width: 380px; margin: 0 auto; border: 1px solid var(--border); box-shadow: 0 25px 50px rgba(0,0,0,0.08); overflow: hidden; transform: rotateY(-5deg) rotateX(5deg); }
    .mockup-header { background: #f8fafc; padding: 15px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .mockup-dots span { width: 8px; height: 8px; border-radius: 50%; background: #cbd5e1; display: inline-block; margin-right: 5px; }
    .mockup-body { padding: 25px; text-align: center; }
    .mockup-logo { height: 30px; margin-bottom: 15px; }
    .mockup-amount { font-size: 32px; font-weight: 800; color: var(--text); margin-bottom: 5px; }
    .mockup-qr { width: 140px; height: 140px; margin: 0 auto 15px; border: 2px dashed #cbd5e1; border-radius: 12px; padding: 10px; position: relative; background: #fff; }
    .mockup-qr svg { width: 100%; height: 100%; }
    @keyframes floatMockup { 0% { transform: translateY(0px); } 50% { transform: translateY(-15px); } 100% { transform: translateY(0px); } }
  </style>
</head>
<body>
<header class="nav">
  <div class="nav-inner">
    <a class="brand" href="index.php">
      <!-- 🔥 LOGO FIXED -->
      <img src="assets/images/G.png" alt="FamGateway">
    </a>
    <div style="display: flex; align-items: center; gap: 15px;">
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
    <div class="badge" style="display: inline-flex; margin-bottom: 20px;">⚡ Automated UPI Verification</div>
    <h1>Know when <br><span>UPI payments</span> arrive.</h1>
    <p>FamGateway reads your FamApp payment emails via IMAP, extracts the UTR and amount, stores everything securely, and triggers webhooks to your server.</p>
    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
      <?php if ($user): ?>
        <a href="dashboard.php" class="btn btn-primary" style="padding: 16px 32px; font-size: 16px;">Go to Dashboard</a>
      <?php else: ?>
        <button onclick="openLoginModal()" class="btn btn-primary" style="padding: 16px 32px; font-size: 16px;">Start for free</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-mockup">
    <div class="mockup-card">
      <div class="mockup-header"><div class="mockup-dots"><span style="background:#ef4444"></span><span style="background:#f59e0b"></span><span style="background:#10b981"></span></div><div style="font-size:11px;font-weight:700;">SECURE CHECKOUT</div></div>
      <div class="mockup-body">
        <img src="assets/images/G.png" class="mockup-logo" alt="Logo">
        <div style="font-size: 10px; color: #64748b; font-weight: 700;">ORDER TOTAL</div>
        <div class="mockup-amount">₹10</div>
        <div class="mockup-qr">
          <svg viewBox="0 0 100 100"><rect x="5" y="5" width="20" height="20" fill="#0f172a"/><rect x="75" y="5" width="20" height="20" fill="#0f172a"/><rect x="5" y="75" width="20" height="20" fill="#0f172a"/></svg>
        </div>
        <div style="font-size: 10px; color: var(--primary); font-weight: 700; margin-bottom: 15px;">SCAN WITH ANY UPI APP</div>
        <div style="width: 100%; padding: 12px; background: var(--primary); color: #fff; border-radius: 8px; font-weight: 700; font-size: 14px;">Verify Payment</div>
      </div>
    </div>
  </div>
</section>
</main>
<script>
    function openLoginModal() { alert('Google Login Modal opens here'); }
    function logout() { fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/'); }
</script>
</body>
</html>
