<?php
require_once __DIR__ . '/../config.php';
$orderId = $_GET['order_id'] ?? '';

if (empty($orderId)) { die("Order ID missing."); }

$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch  = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$order = json_decode(curl_exec($ch), true);
curl_close($ch);

$status = $order['status'] ?? '';
if (!$order || !in_array($status, ['paid', 'completed'], true)) {
    header("Location: /failed.php?order_id=" . urlencode($orderId));
    exit;
}

$utr = $order['utr'] ?? 'N/A';
$merchant_name = $order['merchant_name'] ?? 'GOKUxFAMAAP';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Payment Successful - <?= htmlspecialchars($merchant_name) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; margin: 0; padding: 0; }
        
        /* 🔥 FIX: Full Screen Layout */
        html, body { height: 100%; margin: 0; padding: 0; background: #fff; }
        body { 
            color: #1e293b; display: flex; flex-direction: column; 
            height: 100vh; height: 100dvh; overflow: hidden;
        }
        
        .container { 
            width: 100%; max-width: 480px; margin: 0 auto;
            height: 100%; display: flex; flex-direction: column;
            background: #fff;
        }
        
        /* Header fixed at top */
        .header { padding: 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; flex-shrink: 0; }
        .brand { display: flex; align-items: center; margin-bottom: 12px; }
        .brand img { height: 45px; width: auto; object-fit: contain; }
        
        .order-total-label { font-size: 11px; font-weight: 700; color: #64748b; letter-spacing: 0.5px; text-transform: uppercase; }
        .order-total-amount { font-size: 34px; font-weight: 800; color: #0f172a; display: flex; align-items: baseline; gap: 5px; }
        .order-total-amount span { font-size: 15px; color: #64748b; font-weight: 600; }

        /* Body fills remaining space */
        .card-body { 
            padding: 20px; flex: 1; display: flex; flex-direction: column; 
            overflow-y: auto; justify-content: space-between;
        }
        
        .content-wrap { display: flex; flex-direction: column; align-items: center; justify-content: center; flex: 1; width: 100%; }
        
        /* 🔥 ANIMATION START */
        .success-icon-wrapper { 
            margin: 0 auto 20px; width: 90px; height: 90px; 
            position: relative; display: flex; justify-content: center; align-items: center; 
        }
        
        .success-icon-wrapper::before, .success-icon-wrapper::after { 
            content: ''; position: absolute; inset: 0; 
            background: rgba(16,185,129,0.15); border-radius: 50%; 
            animation: pulse-ring 2s cubic-bezier(0.215, 0.61, 0.355, 1) infinite; 
        }
        .success-icon-wrapper::after { animation-delay: 0.5s; }
        
        .success-icon { 
            width: 70px; height: 70px; background: #10b981; 
            border-radius: 50%; display: flex; justify-content: center; align-items: center; 
            z-index: 1; box-shadow: 0 4px 15px rgba(16,185,129,0.4);
            animation: pop-in 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) both;
        }
        
        .success-icon svg { width: 38px; height: 38px; stroke: white; stroke-width: 3.5; fill: none; stroke-linecap: round; stroke-linejoin: round; }
        .success-icon svg polyline { 
            stroke-dasharray: 48; stroke-dashoffset: 48; 
            animation: draw-check 0.6s cubic-bezier(0.65, 0, 0.45, 1) 0.3s forwards; 
        }

        @keyframes pop-in { 
            0% { transform: scale(0); opacity: 0; } 
            80% { transform: scale(1.1); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes pulse-ring { 
            0% { transform: scale(0.9); opacity: 1; } 
            100% { transform: scale(1.6); opacity: 0; } 
        }
        @keyframes draw-check { 
            100% { stroke-dashoffset: 0; } 
        }
        /* 🔥 ANIMATION END */

        h1 { font-size: 24px; font-weight: 800; color: #10b981; margin-bottom: 5px; text-align: center; }
        .subtitle { font-size: 14px; color: #64748b; margin-bottom: 25px; font-weight: 500; text-align: center; }

        .details-box { text-align: left; margin-bottom: 20px; background: #f8fafc; border-radius: 12px; padding: 10px 20px; border: 1px solid #e2e8f0; width: 100%; }
        .detail-row { display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: #64748b; font-weight: 500; }
        .detail-value { font-weight: 700; color: #0f172a; }
        
        .verified-badge { background: #dcfce7; color: #16a34a; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 5px; }
        
        /* Button pinned to bottom */
        .btn-wrap { margin-top: auto; padding-top: 10px; width: 100%; }
        .home-btn { 
            width: 100%; padding: 16px; background: #e0f2fe; color: #2563eb; 
            border: none; border-radius: 12px; font-size: 16px; font-weight: 700; 
            cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; 
            transition: 0.2s; text-decoration: none; 
        }
        .home-btn:hover { background: #bae6fd; }
        .home-btn svg { fill: currentColor; }
    </style>
</head>
<body>

<div class="container">
    <!-- Header fixed at top -->
    <div class="header">
        <div class="brand">
            <img src="assets/images/logo.png" alt="<?= htmlspecialchars($merchant_name) ?>">
        </div>
        <div class="order-total-label">ORDER TOTAL</div>
        <div class="order-total-amount">₹<?= htmlspecialchars($order['amount'] ?? '0') ?> <span>INR</span></div>
    </div>

    <!-- Main Content -->
    <div class="card-body">
        <div class="content-wrap">
            <div class="success-icon-wrapper">
                <div class="success-icon">
                    <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
            </div>

            <h1>Payment Successful!</h1>
            <p class="subtitle">Thank you for your payment.</p>

            <div class="details-box">
                <div class="detail-row">
                    <span class="detail-label">Merchant</span>
                    <span class="detail-value"><?= htmlspecialchars($merchant_name) ?></span>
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
        </div>

        <!-- Button pinned to bottom -->
        <div class="btn-wrap">
            <a href="/" class="home-btn">
                <svg width="20" height="20" viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                Back to Home
            </a>
        </div>
    </div>
</div>

</body>
</html>
