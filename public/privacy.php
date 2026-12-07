<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Privacy Policy - FamGateway</title>
  
  <!-- 🔥 Open Graph / Facebook -->
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://goku-famapp-production.up.railway.app/privacy.php">
  <meta property="og:title" content="Privacy Policy - FamGateway">
  <meta property="og:description" content="Privacy Policy for FamGateway. Learn how we secure your Gmail App Passwords.">
  <meta property="og:image" content="https://goku-famapp-production.up.railway.app/assets/images/logo.png">

  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .page-content { max-width: 800px; margin: 80px auto; padding: 40px; background: #fff; border-radius: 20px; border: 1px solid var(--border); box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
    h1 { font-size: 32px; font-weight: 800; margin-bottom: 10px; }
    h2 { font-size: 20px; font-weight: 700; margin: 30px 0 15px; color: var(--primary); }
    p, li { font-size: 15px; color: var(--muted); line-height: 1.7; margin-bottom: 15px; }
    ul { padding-left: 20px; margin-bottom: 20px; }
  </style>
</head>
<body>
  <header class="nav">
    <div class="nav-inner">
      <a class="brand" href="index.php"><img src="assets/images/logo.png" alt="FamGateway"></a>
      <a href="index.php" class="btn btn-outline">← Back to Home</a>
    </div>
  </header>

  <div class="page-content">
    <h1>Privacy Policy</h1>
    <p>Last updated: December 2026</p>

    <p>At FamGateway, we take your privacy seriously. This Privacy Policy explains how we collect, use, and protect your personal information when you use our automated UPI payment verification service.</p>

    <h2>1. Information We Collect</h2>
    <ul>
      <li><strong>Google Account Info:</strong> When you sign in, we receive your name, email address, and profile picture.</li>
      <li><strong>Gmail App Password:</strong> To read payment emails, you provide a 16-character Gmail App Password. <strong>This is encrypted using AES-256-CBC before being stored.</strong></li>
      <li><strong>UPI Information:</strong> Your UPI ID and Merchant Name are stored to generate payment QR codes.</li>
    </ul>

    <h2>2. How We Use Your Data</h2>
    <p>We use your data strictly to provide the service:</p>
    <ul>
      <li>Reading payment emails from FamApp via IMAP to extract transaction details (UTR and amount).</li>
      <li>Updating your order status automatically.</li>
      <li>Generating secure payment links and QR codes.</li>
    </ul>

    <h2>3. Data Security & Encryption</h2>
    <p>We implement strict security measures:</p>
    <ul>
      <li>Your Gmail App Password is never stored in plain text. It is heavily encrypted (AES-256).</li>
      <li>Payment records and orders are stored securely in Firebase (Google Cloud).</li>
      <li>We do not log or store your Gmail password in our server logs.</li>
    </ul>

    <h2>4. Data Sharing</h2>
    <p>We do <strong>not</strong> sell, trade, or rent your personal information to third parties. We only share data with infrastructure providers (like Firebase and Railway) strictly to host our service.</p>

    <h2>5. Your Rights</h2>
    <p>You can delete your account and all associated data at any time from the dashboard. Once deleted, your Gmail credentials and order history are permanently erased from our database.</p>

    <h2>6. Contact Us</h2>
    <p>If you have questions about this Privacy Policy, contact us via Telegram at <a href="https://t.me/+0g_P9fTed-UxZmQ9" target="_blank">@HOWTOUSE69</a>.</p>
  </div>
</body>
</html>
