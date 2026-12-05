<?php
require_once __DIR__ . '/../config.php';
$orderId = $_GET['order_id'] ?? '';

if (empty($orderId)) { die("Order ID missing."); }

// Fetch Order
$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch  = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$order = json_decode(curl_exec($ch), true);
curl_close($ch);

// Verify status
$status = $order['status'] ?? '';
if (!$order || !in_array($status, ['paid', 'completed'], true)) {
    header("Location: /failed.php?order_id=" . urlencode($orderId));
    exit;
}

// If UTR is empty, try to get from tx lock or somewhere else
$utr = $order['utr'] ?? 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Payment Successful - GOKUxFAMAAP</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; margin: 0; padding: 0; }
        body { background: #f0f7ff; color: #1e293b; min-height: 100vh; display: flex; justify-content: center; align-items: flex-start; padding: 20px 10px; }
        
        .container { width: 100%; max-width: 420px; background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0; }
        
        /* Top Header */
        .header { padding: 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .brand { display: flex; align-items: center; gap: 8px; font-size: 20px; font-weight: 800; color: #0f172a; margin-bottom: 15px; }
        .brand-logo { width: 28px; height: 28px; background: #2563eb; border-radius: 8px; display: flex; justify-content: center; align-items: center; color: white; font-weight: 900; font-size: 18px; }
        .brand-text span { color: #2563eb; }
        .order-total-label { font-size: 12px; font-weight: 700; color: #64748b; letter-spacing: 0.5px; text-transform: uppercase; }
        .order-total-amount { font-size: 36px; font-weight: 800; color: #0f172a; display: flex; align-items: baseline; gap: 5px; }
        .order-total-amount span { font-size: 16px; color: #64748b; font-weight: 600; }

        /* Card Body */
        .card-body { padding: 30px 20px; text-align: center; }
        
        /* Success Icon */
        .success-icon-wrapper { margin: 0 auto 20px; width: 90px; height: 90px; background: #ecfdf5; border-radius: 50%; display: flex; justify-content: center; align-items: center; position: relative; }
        .success-icon-wrapper::before { content: ''; position: absolute; width: 110px; height: 110px; background: rgba(16,185,129,0.1); border-radius: 50%; z-index: 0; }
        .success-icon { width: 60px; height: 60px; background: #10b981; border-radius: 50%; display: flex; justify-content: center; align-items: center; z-index: 1; box-shadow: 0 4px 10px rgba(16,185,129,0.3); }
        .success-icon svg { width: 32px; height: 32px; stroke: white; stroke-width: 3; }

        h1 { font-size: 24px; font-weight: 800; color: #10b981; margin-bottom: 8px; }
        .subtitle { font-size: 14px; color: #64748b; margin-bottom: 30px; font-weight: 500; }

        /* Details Box */
        .details-box { text-align: left; margin-bottom: 25px; }
        .detail-row { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: #64748b; font-weight: 500; }
        .detail-value { font-weight: 700; color: #0f172a; }
        
        /* Badge */
        .verified-badge { background: #dcfce7; color: #16a34a; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 5px; }
        
        /* Button */
        .home-btn { width: 100%; padding: 16px; background: #e0f2fe; color: #2563eb; border: none; border-radius: 12px; font-size: 16px; font-weight: 700; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; transition: 0.2s; }
        .home-btn:hover { background: #bae6fd; }
        .home-btn svg { fill: currentColor; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="brand">
            <div class="brand-logo">G</div>
            <div class="brand-text">GOKUx<span>FAMAAP</span></div>
        </div>
        <div class="order-total-label">ORDER TOTAL</div>
        <div class="order-total-amount">₹<?= htmlspecialchars($order['amount'] ?? '0') ?> <span>INR</span></div>
    </div>

    <div class="card-body">
        <div class="success-icon-wrapper">
            <div class="success-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
            </div>
        </div>

        <h1>Payment Successful!</h1>
        <p class="subtitle">Thank you for your payment.</p>

        <div class="details-box">
            <div class="detail-row">
                <span class="detail-label">Merchant</span>
                <span class="detail-value">GOKUxFAMAAP</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Order ID</span>
                <span class="detail-value"><?= htmlspecialchars($orderId) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Transaction ID</span>
                <span class="detail-value"><?= htmlspecialchars($utr) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Verification</span>
                <span class="verified-badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Payment received
                </span>
            </div>
        </div>

        <a href="/" class="home-btn">
            <svg width="20" height="20" viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
            Back to Home
        </a>
    </div>
</div>

</body>
</html>
