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
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="assets/images/logo.png">

  <!-- Open Graph -->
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
    /* Global Styles */
    :root {
      --bg: #f8fafc;
      --text: #0f172a;
      --muted: #64748b;
      --primary: #2563eb;
      --primary-hover: #1d4ed8;
      --border: #e2e8f0;
    }
    * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
    body { background: var(--bg); color: var(--text); min-height: 100vh; overflow-x: hidden; }
    a { text-decoration: none; color: inherit; }
    
    .bg-glow { position: fixed; width: 600px; height: 600px; background: radial-gradient(circle, rgba(37,99,235,0.08) 0%, transparent 70%); top: -200px; right: -200px; z-index: -1; pointer-events: none; }
    .bg-glow-2 { position: fixed; width: 500px; height: 500px; background: radial-gradient(circle, rgba(255,138,0,0.05) 0%, transparent 70%); bottom: -100px; left: -100px; z-index: -1; pointer-events: none; }

    /* Navbar */
    .nav { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 100; }
    .nav-inner { display: flex; justify-content: space-between; align-items: center; height: 70px; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
    .brand img { height: 35px; }
    .links { display: flex; gap: 30px; list-style: none; font-weight: 600; font-size: 14px; color: var(--muted); }
    .links a:hover { color: var(--primary); }
    
    .btn { padding: 10px 20px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; transition: 0.2s; border: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-family: inherit; }
    .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
    .btn-primary:hover { background: var(--primary-hover); transform: translateY(-2px); }
    .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .btn-outline:hover { background: #f1f5f9; transform: translateY(-2px); }
    
    /* Hero Section */
    .hero { max-width: 1200px; margin: 80px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
    .hero-text h1 { font-size: 54px; font-weight: 800; line-height: 1.1; margin-bottom: 20px; letter-spacing: -1.5px; }
    .hero-text h1 span { color: var(--primary); position: relative; display: inline-block; }
    .hero-text h1 span::after { content: ''; position: absolute; width: 100%; height: 8px; background: rgba(37,99,235,0.2); bottom: 5px; left: 0; z-index: -1; }
    .hero-text p { font-size: 18px; color: var(--muted); margin-bottom: 30px; line-height: 1.6; max-width: 480px; }
    .hero-badges { display: flex; gap: 15px; margin-top: 30px; }
    .badge { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: #166534; background: #dcfce7; padding: 6px 12px; border-radius: 20px; }
    .badge svg { width: 14px; height: 14px; fill: currentColor; }

    /* Mockup UI */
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
  </style>
</head>
<body data-logged-in="<?= $user ? 'true' : 'false' ?>">

<div class="bg-glow"></div>
<div class="bg-glow-2"></div>

<!-- Navbar -->
<header class="nav">
  <div class="nav-inner">
    <a class="brand" href="index.php">
      <img src="assets/images/logo.png" alt="FamGateway">
    </a>
    
    <ul class="links">
      <li><a href="javascript:void(0)">Features</a></li>
      <li><a href="javascript:void(0)">API</a></li>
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
<!-- Hero Section -->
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
    </div>
    
    <div class="hero-badges">
      <span class="badge"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg> No Credit Card</span>
      <span class="badge"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg> Instant Setup</span>
    </div>
  </div>

  <!-- Mockup UI -->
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
              <span class="mockup-timer">08:52</span>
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
</main>

<!-- Login Modal -->
<div id="loginModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5);">
  <div style="background: #fff; padding: 40px; border-radius: 20px; text-align: center; max-width: 400px; width: 90%; margin: auto; position: relative; top: 20%;">
    <button onclick="closeLoginModal()" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
    <h2 style="font-size: 24px; font-weight: 800; margin-bottom: 10px;">Welcome Back</h2>
    <p style="color: #64748b; font-size: 14px; margin-bottom: 25px;">Sign in with Google to access your dashboard.</p>
    
    <button onclick="doGoogleLogin()" id="googleLoginBtn" class="btn btn-primary" style="width: 100%; background: #fff; color: #111; border: 1px solid #e2e8f0; padding: 14px;">
      Continue with Google
    </button>
  </div>
</div>

<!-- Firebase SDK for Login -->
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
    function openLoginModal() { document.getElementById('loginModal').style.display = 'flex'; }
    function closeLoginModal() { document.getElementById('loginModal').style.display = 'none'; }
    function logout() { fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/'); }
</script>

</body>
</html>
