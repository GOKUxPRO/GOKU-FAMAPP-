<?php
require_once __DIR__ . '/../config.php';
$orderId = $_GET['order_id'] ?? '';

if (empty($orderId)) { die("Order ID is missing!"); }

$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch  = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$order = json_decode(curl_exec($ch), true);
curl_close($ch);

if (!$order) { die("Order not found!"); }

$upi_id = $order['upi_id'] ?? '';
$amount = $order['amount'] ?? '';
$merchant_name = $order['merchant_name'] ?? 'GOKUxFAMAAP';

if (empty($upi_id) && !empty($order['user_id'])) {
    $uUrl = rtrim(FIREBASE_DB_URL, '/') . '/users/' . urlencode($order['user_id']) . '.json';
    $ch   = curl_init($uUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $userData = json_decode(curl_exec($ch), true);
    curl_close($ch);
    $upi_id = $userData['upi_id'] ?? ($userData['settings']['upi_id'] ?? '');
    $merchant_name = $userData['settings']['merchant_name'] ?? $merchant_name;
}

$upiUri = "upi://pay?pa=" . urlencode($upi_id) . "&pn=" . urlencode($merchant_name) . "&am=" . urlencode((string)$amount) . "&cu=INR";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pay ₹<?= htmlspecialchars($amount) ?> - <?= htmlspecialchars($merchant_name) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; margin: 0; padding: 0; }
        
        /* 🔥 FIX: Full Screen Layout */
        html, body { 
            height: 100%; margin: 0; padding: 0; background: #fff;
        }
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
        
        .content-wrap { display: flex; flex-direction: column; gap: 15px; }
        
        /* QR Code */
        .qr-wrapper { display: flex; justify-content: center; margin-top: 5px; margin-bottom: 5px; position: relative; }
        .qr-container { padding: 10px; border: 2px dashed #cbd5e1; border-radius: 16px; position: relative; background: #fff; }
        .upi-logo-overlay { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #fff; padding: 4px; border-radius: 6px; width: 45px; display: flex; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .upi-logo-overlay img { width: 100%; height: auto; object-fit: contain; }
        
        .scan-text { text-align: center; color: #2563eb; font-size: 11px; font-weight: 700; letter-spacing: 1px; margin-bottom: 10px; }

        /* 2x2 Grid Details */
        .details-grid { 
            display: grid; grid-template-columns: 1fr 1fr; gap: 10px; 
            background: #f8fafc; padding: 15px; border-radius: 12px; border: 1px solid #e2e8f0;
        }
        .detail-item { display: flex; flex-direction: column; gap: 4px; }
        .detail-label { color: #64748b; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .detail-value { font-weight: 700; color: #0f172a; font-size: 13px; display: flex; align-items: center; gap: 4px; word-break: break-all; }
        .copy-btn { background: none; border: none; cursor: pointer; color: #94a3b8; padding: 0; display: flex; align-items: center; }
        .copy-btn:hover { color: #2563eb; }
        
        .timer-badge { background: #e0f2fe; color: #2563eb; padding: 2px 8px; border-radius: 10px; font-weight: 700; font-size: 11px; display: inline-flex; align-items: center; gap: 4px; }

        /* Inputs */
        .input-group { margin-top: 5px; }
        .input-label { font-size: 12px; font-weight: 700; color: #0f172a; margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
        .input-wrapper { position: relative; display: flex; align-items: center; }
        .input-wrapper input { 
            width: 100%; padding: 14px 14px 14px 38px; 
            border: 1.5px solid #cbd5e1; border-radius: 10px; 
            font-size: 14px; font-weight: 600; outline: none; transition: 0.2s; color: #0f172a; 
            background: #fff;
        }
        .input-wrapper input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        .input-wrapper input::placeholder { color: #94a3b8; font-weight: 500; font-size: 13px; text-transform: none;}
        .input-icon { position: absolute; left: 12px; fill: #94a3b8; width: 16px; height: 16px; }
        
        /* Button at bottom */
        .btn-wrap { margin-top: auto; padding-top: 15px; padding-bottom: 5px; }
        .verify-btn { 
            width: 100%; padding: 16px; background: #3b82f6; color: #fff; 
            border: none; border-radius: 12px; font-size: 16px; font-weight: 700; 
            cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; 
            transition: 0.2s; box-shadow: 0 4px 15px rgba(59,130,246,0.3);
        }
        .verify-btn:hover { background: #2563eb; }
        .verify-btn:disabled { opacity: 0.7; cursor: not-allowed; }
        
        #toast { visibility: hidden; min-width: 200px; background-color: #10b981; color: #fff; text-align: center; border-radius: 8px; padding: 10px; position: fixed; z-index: 1000; left: 50%; bottom: 30px; font-size: 13px; font-weight: 600; transform: translateX(-50%); opacity: 0; transition: opacity 0.3s, bottom 0.3s; }
        #toast.show { visibility: visible; opacity: 1; bottom: 50px; }
        .spinner { border: 2px solid rgba(255,255,255,0.3); border-top: 2px solid #fff; border-radius: 50%; width: 18px; height: 18px; animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>

<div class="container">
    <!-- Header Section -->
    <div class="header">
        <div class="brand">
            <img src="assets/images/logo.png" alt="<?= htmlspecialchars($merchant_name) ?>">
        </div>
        <div class="order-total-label">ORDER TOTAL</div>
        <div class="order-total-amount">₹<?= htmlspecialchars($amount) ?> <span>INR</span></div>
    </div>

    <!-- Main Content (Fills screen) -->
    <div class="card-body">
        <div class="content-wrap">
            <div class="qr-wrapper">
                <div class="qr-container">
                    <div id="qrcode"></div>
                    <div class="upi-logo-overlay">
                        <img src="assets/images/upi.png" alt="UPI">
                    </div>
                </div>
            </div>
            <div class="scan-text">SCAN WITH ANY UPI APP</div>

            <div class="details-grid">
                <div class="detail-item">
                    <span class="detail-label">Merchant</span>
                    <span class="detail-value"><?= htmlspecialchars($merchant_name) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">UPI ID</span>
                    <span class="detail-value">
                        <?= htmlspecialchars($upi_id) ?>
                        <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($upi_id) ?>')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        </button>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Expires in</span>
                    <span class="detail-value">
                        <span class="timer-badge">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span id="timer">10:00</span>
                        </span>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Order ID</span>
                    <span class="detail-value">
                        <?= htmlspecialchars($orderId) ?>
                        <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($orderId) ?>')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        </button>
                    </span>
                </div>
            </div>

            <div class="input-group">
                <label class="input-label">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="#2563eb"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm-5 14H4v-2h11v2zm3-4H4v-2h14v2zm0-4H4V8h14v2z"/></svg>
                    UTR / Transaction ID
                </label>
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                    <input type="text" id="utrInput" placeholder="Enter UTR or Transaction ID" autocomplete="off" style="text-transform: uppercase;">
                </div>
            </div>
        </div>

        <!-- Button pinned to bottom -->
        <div class="btn-wrap">
            <button class="verify-btn" id="verifyBtn" onclick="submitUTR()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                Verify Payment
            </button>
        </div>
    </div>
</div>

<div id="toast">Copied!</div>

<script>
    const orderId = <?= json_encode($orderId) ?>;
    const upiUri = <?= json_encode($upiUri) ?>;
    
    new QRCode(document.getElementById("qrcode"), {
        text: upiUri,
        width: 140,
        height: 140,
        colorDark : "#0f172a",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });

    let timeLeft = 600; 
    const timerElement = document.getElementById('timer');
    const timerInterval = setInterval(() => {
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            timerElement.innerText = "00:00";
            document.getElementById('verifyBtn').disabled = true;
            document.getElementById('verifyBtn').innerText = "Session Expired";
            return;
        }
        timeLeft--;
        let m = Math.floor(timeLeft / 60);
        let s = timeLeft % 60;
        timerElement.innerText = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
    }, 1000);

    const checkStatus = setInterval(() => {
        fetch(`/api/check_status.php?order_id=${encodeURIComponent(orderId)}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'paid') {
                    clearInterval(checkStatus);
                    clearInterval(timerInterval);
                    window.location.href = `/success.php?order_id=${encodeURIComponent(orderId)}`;
                }
            }).catch(err => console.log("Checking...", err));
    }, 3000);

    function copyText(text) {
        navigator.clipboard.writeText(text);
        const toast = document.getElementById("toast");
        toast.className = "show";
        setTimeout(function(){ toast.className = toast.className.replace("show", ""); }, 2000);
    }

    async function submitUTR() {
        let utr = document.getElementById('utrInput').value.trim().toUpperCase();

        if (utr.length < 6) {
            alert("Please enter a valid UTR / Transaction ID.");
            return;
        }

        const btn = document.getElementById('verifyBtn');
        btn.disabled = true;
        btn.innerHTML = '<div class="spinner"></div> Checking...';

        try {
            const res = await fetch('api.php?action=verify_order', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ order_id: orderId, utr: utr })
            });
            const data = await res.json();

            if (data.success) {
                window.location.href = `/success.php?order_id=${encodeURIComponent(orderId)}`;
            } else {
                alert("❌ " + (data.error || "Verification failed."));
                btn.disabled = false;
                btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Verify Payment';
            }
        } catch(e) {
            alert("Network error. Please try again.");
            btn.disabled = false;
            btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Verify Payment';
        }
    }
</script>
</body>
</html>
