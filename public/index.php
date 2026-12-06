<?php
require_once __DIR__ . '/../src/auth.php';
$user = current_user();

// If user is logged in, fetch their settings from Firebase
$settings = [];
$apiKey = '';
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
  <title>FamGateway — Premium UPI Verification</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Firebase SDK for Google Login -->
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
        const originalText = btn.innerHTML;
        btn.innerHTML = 'Connecting...';
        btn.disabled = true;
        
        try {
            const result = await signInWithPopup(auth, provider);
            const idToken = await result.user.getIdToken(true);
            
            const response = await fetch("/auth.php", {
                method: "POST",
                credentials: "same-origin",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ idToken })
            });
            const data = await response.json();
            if (data.ok) {
                window.location.reload();
            } else {
                alert("Login failed: " + data.error);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        } catch (error) {
            alert("Google Login Error: " + error.message);
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }
  </script>

  <style>
    :root {
      --primary: #2563eb;
      --primary-hover: #1d4ed8;
      --bg: #f8fafc;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
      --card-bg: #ffffff;
    }
    * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
    body { background: var(--bg); color: var(--text); min-height: 100vh; overflow-x: hidden; }
    a { text-decoration: none; color: inherit; }
    
    /* Background Blobs */
    .blob { position: fixed; border-radius: 50%; filter: blur(100px); z-index: -1; opacity: 0.4; animation: float 15s infinite alternate ease-in-out; pointer-events: none; }
    .blob-1 { width: 500px; height: 500px; background: #bfdbfe; top: -150px; left: -150px; }
    .blob-2 { width: 400px; height: 400px; background: #e9d5ff; bottom: -100px; right: -100px; animation-delay: -5s; }
    @keyframes float { 0% { transform: translate(0, 0) scale(1); } 100% { transform: translate(50px, 50px) scale(1.1); } }

    /* Navbar */
    .nav { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 100; }
    .nav-inner { display: flex; justify-content: space-between; align-items: center; height: 70px; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
    .brand img { height: 35px; }
    .nav-actions { display: flex; align-items: center; gap: 15px; }
    .user-profile img { width: 36px; height: 36px; border-radius: 50%; border: 2px solid var(--primary); }
    .btn-logout { background: #fee2e2; color: #ef4444; border: none; padding: 8px 16px; border-radius: 8px; font-weight: 700; cursor: pointer; transition: 0.2s; }
    .btn-logout:hover { background: #fecaca; }

    /* 🌟 LANDING PAGE (Only for logged out users) 🌟 */
    .landing-hero { text-align: center; padding: 100px 20px; max-width: 800px; margin: 0 auto; }
    .landing-hero h1 { font-size: 56px; font-weight: 800; line-height: 1.1; margin-bottom: 20px; letter-spacing: -1.5px; }
    .landing-hero h1 span { color: var(--primary); }
    .landing-hero p { font-size: 18px; color: var(--muted); margin-bottom: 40px; }
    
    .google-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; padding: 16px 32px; border-radius: 12px; border: 1px solid var(--border); background: #fff; font-size: 16px; font-weight: 700; cursor: pointer; transition: 0.3s; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .google-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }

    /* 🌟 PREMIUM DASHBOARD (For logged in users) 🌟 */
    .dashboard-container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }
    .dash-header { margin-bottom: 30px; }
    .dash-header h1 { font-size: 32px; font-weight: 800; color: var(--text); margin-bottom: 5px; }
    .dash-header p { color: var(--muted); font-size: 15px; }

    .dash-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; }
    
    .glass-card { 
        background: var(--card-bg); border-radius: 24px; padding: 30px; 
        border: 1px solid rgba(226, 232, 240, 0.8); 
        box-shadow: 0 20px 40px rgba(0,0,0,0.03); 
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        display: flex; flex-direction: column;
    }
    .glass-card:hover { transform: translateY(-4px); box-shadow: 0 25px 50px rgba(0,0,0,0.06); }
    
    .card-title { font-size: 18px; font-weight: 800; color: var(--text); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .card-icon { width: 32px; height: 32px; background: #eff6ff; color: var(--primary); border-radius: 8px; display: flex; justify-content: center; align-items: center; }

    .input-group { margin-bottom: 15px; }
    .input-group label { display: block; font-size: 13px; font-weight: 700; color: var(--muted); margin-bottom: 8px; }
    .premium-input { width: 100%; padding: 14px; border-radius: 12px; border: 1px solid var(--border); background: #f8fafc; font-size: 14px; font-weight: 600; color: var(--text); outline: none; transition: 0.2s; font-family: inherit; }
    .premium-input:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(37,99,235,0.1); }
    
    .btn-primary { width: 100%; padding: 14px; border-radius: 12px; border: none; background: var(--primary); color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
    .btn-primary:hover { background: var(--primary-hover); transform: translateY(-1px); }
    .btn-primary:disabled { opacity: 0.7; cursor: not-allowed; }

    .btn-success { background: #10b981; box-shadow: 0 4px 12px rgba(16,185,129,0.3); }
    .btn-success:hover { background: #059669; }
    
    .btn-outline { background: transparent; border: 2px solid var(--border); color: var(--text); box-shadow: none; }
    .btn-outline:hover { background: #f8fafc; border-color: #cbd5e1; }

    /* API Key Box */
    .api-box { background: #0f172a; color: #4ade80; padding: 16px; border-radius: 12px; font-family: monospace; font-size: 14px; text-align: center; margin-bottom: 15px; word-break: break-all; border: 1px dashed #334155; }
    
    /* Link Generator Box */
    .link-result { background: #f0fdf4; border: 1px solid #bbf7d0; padding: 15px; border-radius: 12px; margin-top: 15px; display: none; }
    .link-url { font-family: monospace; font-size: 13px; color: #166534; word-break: break-all; margin-bottom: 10px; font-weight: 600; display: block; }
    .input-row { display: flex; gap: 10px; }
    .input-row input { flex: 1; }
    .input-row button { width: auto; padding: 0 20px; white-space: nowrap; }

    /* Toast */
    #toast { visibility: hidden; min-width: 250px; background: #10b981; color: #fff; text-align: center; border-radius: 12px; padding: 14px; position: fixed; z-index: 1000; left: 50%; bottom: 30px; font-size: 14px; font-weight: 700; transform: translateX(-50%); opacity: 0; transition: all 0.3s; box-shadow: 0 10px 30px rgba(16,185,129,0.4); }
    #toast.show { visibility: visible; opacity: 1; bottom: 50px; }
    
    .spinner { border: 3px solid rgba(255,255,255,0.3); border-top: 3px solid #fff; border-radius: 50%; width: 18px; height: 18px; animation: spin 1s linear infinite; display: inline-block; vertical-align: middle; margin-right: 8px;}
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
  </style>
</head>
<body>

<!-- Background Blobs -->
<div class="blob blob-1"></div>
<div class="blob blob-2"></div>

<!-- Navbar -->
<header class="nav">
  <div class="nav-inner">
    <a class="brand" href="/">
      <img src="assets/images/logo.png" alt="FamGateway">
    </a>
    <div class="nav-actions">
      <?php if ($user): ?>
        <div class="user-profile" style="display: flex; align-items: center; gap: 10px;">
          <?php if (!empty($user['picture'])): ?>
            <img src="<?= htmlspecialchars($user['picture']) ?>" alt="Profile">
          <?php endif; ?>
          <span style="font-weight: 600; font-size: 14px; display: none; md:inline-block;"><?= htmlspecialchars($user['name'] ?? 'User') ?></span>
          <button onclick="logout()" class="btn-logout">Logout</button>
        </div>
      <?php endif; ?>
    </div>
  </div>
</header>

<main>
  <?php if (!$user): ?>
    <!-- 🔥 LANDING PAGE (Logged Out) -->
    <div class="landing-hero">
      <h1>Automate your <span>UPI Payments</span> verification.</h1>
      <p>FamGateway securely reads your FamApp payment emails, extracts the UTR, and instantly updates your order status via API.</p>
      
      <button id="googleLoginBtn" onclick="doGoogleLogin()" class="google-btn">
        <svg width="22" height="22" viewBox="0 0 48 48">
          <path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.5 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.3 13.4 17.7 9.5 24 9.5z"/>
          <path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-3.2-.4-4.7H24v9h12.4c-.5 2.9-2.2 5.3-4.6 7l7.2 5.6c4.2-3.9 6.6-9.6 6.6-16.9z"/>
          <path fill="#FBBC05" d="M10.4 28.7c-.5-1.4-.8-2.9-.8-4.7s.3-3.3.8-4.7l-7.8-6.1C1 16.7 0 20.2 0 24s1 7.3 2.6 10.8l7.8-6.1z"/>
          <path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.2-5.6c-2 1.4-4.6 2.2-8.7 2.2-6.3 0-11.7-3.9-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/>
        </svg>
        Continue with Google
      </button>
    </div>

  <?php else: ?>
    <!-- 🚀 PREMIUM DASHBOARD (Logged In) -->
    <div class="dashboard-container">
      
      <div class="dash-header">
        <h1>Welcome back, <?= explode(' ', $user['name'] ?? 'Developer')[0] ?> 👋</h1>
        <p>Manage your connection, API keys, and payment links from one place.</p>
      </div>

      <div class="dash-grid">
        
        <!-- Card 1: Connect Settings -->
        <div class="glass-card">
          <div class="card-title">
            <div class="card-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
            Connect Account
          </div>
          <form id="connectForm">
            <div class="input-group">
              <label>Gmail ID</label>
              <input type="email" id="gmail" class="premium-input" value="<?= htmlspecialchars($existingGmail ?? '') ?>" placeholder="name@gmail.com" required>
            </div>
            <div class="input-group">
              <label>Gmail App Password (16 chars)</label>
              <input type="password" id="app_password" class="premium-input" placeholder="Leave blank to keep current">
            </div>
            <div class="input-group">
              <label>FamPay UPI ID</label>
              <input type="text" id="upi_id" class="premium-input" value="<?= htmlspecialchars($existingUpi ?? '') ?>" placeholder="name@fam" required>
            </div>
            <div class="input-group">
              <label>Merchant Name (Shows on Checkout)</label>
              <input type="text" id="merchant_name" class="premium-input" value="<?= htmlspecialchars($existingMerchant ?? '') ?>" placeholder="Your Brand Name" required>
            </div>
            <button type="submit" id="saveBtn" class="btn-primary">Save Settings</button>
            <div id="statusMsg" style="text-align: center; font-size: 13px; margin-top: 12px; font-weight: 600;"></div>
          </form>
        </div>

        <!-- Card 2: API Access -->
        <div class="glass-card">
          <div class="card-title">
            <div class="card-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg></div>
            API Access
          </div>
          <p style="font-size: 13px; color: var(--muted); margin-bottom: 15px;">Use this API key to integrate FamGateway into your application.</p>
          
          <div class="api-box" id="apiKeyContainer">
            <?= $apiKey ? htmlspecialchars($apiKey) : 'Not generated yet' ?>
          </div>
          
          <button type="button" id="genKeyBtn" class="btn-primary btn-success" style="margin-bottom: 10px;">
            <?= $apiKey ? 'Generate New Key' : 'Generate API Key' ?>
          </button>
          <button type="button" onclick="copyKey()" class="btn-primary btn-outline">Copy Key</button>
        </div>

        <!-- Card 3: Payment Link Generator -->
        <div class="glass-card">
          <div class="card-title">
            <div class="card-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg></div>
            Payment Link Generator
          </div>
          <p style="font-size: 13px; color: var(--muted); margin-bottom: 15px;">Create a quick link to send to your customers.</p>
          
          <div class="input-row">
            <input type="number" id="linkAmount" class="premium-input" placeholder="Amount (₹)" min="1" step="1">
            <button type="button" id="genLinkBtn" class="btn-primary btn-success">Generate</button>
          </div>

          <div id="linkResult" class="link-result">
            <span class="link-url" id="generatedLink"></span>
            <button type="button" class="btn-primary" style="padding: 10px; font-size: 13px;" onclick="copyPaymentLink()">Copy Link</button>
          </div>
        </div>

      </div>
    </div>
  <?php endif; ?>
</main>

<div id="toast">Copied to clipboard!</div>

<script>
  const existingApiKey = "<?= $apiKey ?>";
  const isLoggedIn = <?= $user ? 'true' : 'false' ?>;

  function logout() {
    fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/');
  }

  <?php if ($user): ?>
  // 1. Save Settings
  document.getElementById('connectForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = document.getElementById('saveBtn');
      const status = document.getElementById('statusMsg');
      btn.innerHTML = '<div class="spinner"></div> Saving...';
      btn.disabled = true;
      
      const data = {
          gmail: document.getElementById('gmail').value,
          app_password: document.getElementById('app_password').value,
          upi_id: document.getElementById('upi_id').value,
          merchant_name: document.getElementById('merchant_name').value
      };

      try {
          const res = await fetch('/api/connect.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify(data)
          });
          const result = await res.json();
          
          if (result.ok) {
              status.style.color = '#10b981';
              status.textContent = 'Settings saved successfully!';
              document.getElementById('app_password').value = '';
          } else {
              throw new Error(result.error || 'Failed to save');
          }
      } catch (err) {
          status.style.color = '#ef4444';
          status.textContent = err.message;
      } finally {
          btn.innerHTML = 'Save Settings';
          btn.disabled = false;
      }
  });

  // 2. Generate API Key
  document.getElementById('genKeyBtn').addEventListener('click', async () => {
      if(!confirm('Are you sure? The old API key will stop working.')) return;
      
      const btn = document.getElementById('genKeyBtn');
      btn.innerHTML = '<div class="spinner"></div> Generating...';
      btn.disabled = true;
      
      try {
          const res = await fetch('/api/generate_key.php', { method: 'POST' });
          const data = await res.json();
          if(data.ok) {
              document.getElementById('apiKeyContainer').textContent = data.api_key;
              window.location.reload(); // Reload to update JS variable for Link Generator
          } else {
              alert('Error: ' + data.error);
          }
      } catch(e) {
          alert('Failed to generate key');
      } finally {
          btn.innerHTML = 'Generate New Key';
          btn.disabled = false;
      }
  });

  function copyKey() {
      const key = document.getElementById('apiKeyContainer').textContent.trim();
      if(key && key !== 'Not generated yet') {
          navigator.clipboard.writeText(key);
          showToast();
      } else {
          alert('Please generate an API Key first.');
      }
  }

  // 3. Payment Link Generator
  document.getElementById('genLinkBtn').addEventListener('click', async () => {
      const amount = document.getElementById('linkAmount').value;
      if(!amount || amount <= 0) return alert('Please enter a valid amount.');
      if(!existingApiKey || existingApiKey === '') return alert('Please generate an API key first.');

      const btn = document.getElementById('genLinkBtn');
      btn.innerHTML = '<div class="spinner"></div>';
      btn.disabled = true;

      try {
          const res = await fetch('api.php?action=create_order', {
              method: 'POST',
              headers: {'Content-Type': 'application/json'},
              body: JSON.stringify({ api_key: existingApiKey, amount: amount })
          });
          const data = await res.json();

          if(data.success) {
              const baseUrl = window.location.origin;
              const payLink = `${baseUrl}/checkout.php?order_id=${data.order_id}`;
              
              document.getElementById('generatedLink').textContent = payLink;
              document.getElementById('linkResult').style.display = 'block';
          } else {
              alert('Error: ' + data.error);
          }
      } catch(e) {
          alert('Network error. Could not generate link.');
      } finally {
          btn.innerHTML = 'Generate'; 
          btn.disabled = false;
      }
  });

  function copyPaymentLink() {
      const link = document.getElementById('generatedLink').textContent.trim();
      if(link) {
          navigator.clipboard.writeText(link);
          showToast();
      }
  }
  <?php endif; ?>

  function showToast() {
      const toast = document.getElementById("toast");
      toast.className = "show";
      setTimeout(function(){ toast.className = toast.className.replace("show", ""); }, 3000);
  }
</script>

</body>
</html>
