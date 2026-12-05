<?php
require_once __DIR__ . '/../config.php';
$orderId = $_GET['order_id'] ?? '';

if (empty($orderId)) {
    die("Order ID is missing!");
}

// Load order from Firebase
$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch  = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$order = json_decode(curl_exec($ch), true);
curl_close($ch);

if (!$order) {
    die("Order not found!");
}

$upi_id = $order['upi_id'] ?? '';
$amount = $order['amount'] ?? '';

// Fallback if upi_id missing
if (empty($upi_id) && !empty($order['user_id'])) {
    $uUrl = rtrim(FIREBASE_DB_URL, '/') . '/users/' . urlencode($order['user_id']) . '.json';
    $ch   = curl_init($uUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $userData = json_decode(curl_exec($ch), true);
    curl_close($ch);
    $upi_id = $userData['upi_id'] ?? ($userData['settings']['upi_id'] ?? '');
}

$upiUri = "upi://pay?pa=" . urlencode($upi_id) . "&pn=" . urlencode("GOKUxFAMAAP") . "&am=" . urlencode((string)$amount) . "&cu=INR";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pay ₹<?= htmlspecialchars($amount) ?> - GOKUxFAMAAP</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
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
        .card-body { padding: 25px 20px; }
        
        /* QR Code Box */
        .qr-wrapper { display: flex; justify-content: center; margin-bottom: 20px; position: relative; }
        .qr-container { padding: 15px; border: 2px dashed #cbd5e1; border-radius: 16px; position: relative; background: #fff; }
        #qrcode img { margin: 0 auto; }
        /* UPI Logo in center */
        .upi-logo-overlay { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #fff; padding: 5px; border-radius: 8px; width: 60px; display: flex; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .scan-text { text-align: center; color: #2563eb; font-size: 12px; font-weight: 700; letter-spacing: 1px; margin-bottom: 25px; }

        /* Details List */
        .details-list { display: flex; flex-direction: column; gap: 15px; margin-bottom: 20px; border-bottom: 1px dashed #e2e8f0; padding-bottom: 20px; }
        .detail-row { display: flex; justify-content: space-between; align-items: center; font-size: 14px; }
        .detail-label { color: #64748b; display: flex; align-items: center; gap: 8px; font-weight: 500; }
        .detail-value { font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 6px; }
        .icon { width: 18px; height: 18px; fill: #2563eb; }
        .copy-btn { background: none; border: none; cursor: pointer; color: #94a3b8; display: flex; align-items: center; }
        .copy-btn:hover { color: #2563eb; }
        
        /* Timer Badge */
        .timer-badge { background: #e0f2fe; color: #2563eb; padding: 4px 10px; border-radius: 20px; font-weight: 700; font-size: 13px; display: flex; align-items: center; gap: 5px; }

        /* Inputs */
        .input-group { margin-bottom: 15px; }
        .input-label { font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 8px; display: flex; align-items: center; gap: 6px; }
        .input-wrapper { position: relative; display: flex; align-items: center; }
        .input-wrapper input { width: 100%; padding: 14px 14px 14px 40px; border: 1.5px solid #cbd5e1; border-radius: 12px; font-size: 14px; font-weight: 500; outline: none; transition: 0.2s; color: #0f172a; }
        .input-wrapper input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        .input-wrapper input::placeholder { color: #94a3b8; font-weight: 400; }
        .input-icon { position: absolute; left: 14px; fill: #94a3b8; width: 16px; height: 16px; }
        
        /* Main Button */
        .verify-btn { width: 100%; padding: 16px; background: #3b82f6; color: #fff; border: none; border-radius: 12px; font-size: 16px; font-weight: 700; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; transition: 0.2s; box-shadow: 0 4px 15px rgba(59,130,246,0.3); }
        .verify-btn:hover { background: #2563eb; transform: translateY(-1px); }
        .verify-btn:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }
        
        .info-text { text-align: center; font-size: 12px; color: #64748b; margin-top: 15px; display: flex; justify-content: center; align-items: center; gap: 5px; font-weight: 500; }

        /* Toast */
        #toast { visibility: hidden; min-width: 250px; background-color: #10b981; color: #fff; text-align: center; border-radius: 8px; padding: 12px; position: fixed; z-index: 1000; left: 50%; bottom: 30px; font-size: 14px; font-weight: 600; transform: translateX(-50%); opacity: 0; transition: opacity 0.3s, bottom 0.3s; }
        #toast.show { visibility: visible; opacity: 1; bottom: 50px; }

        .spinner { border: 3px solid rgba(255,255,255,0.3); border-top: 3px solid #fff; border-radius: 50%; width: 20px; height: 20px; animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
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
        <div class="order-total-amount">₹<?= htmlspecialchars($amount) ?> <span>INR</span></div>
    </div>

    <div class="card-body">
        <div class="qr-wrapper">
            <div class="qr-container">
                <div id="qrcode"></div>
                <!-- SVG UPI Logo overlaid in center -->
                <div class="upi-logo-overlay">
                    <svg viewBox="0 0 100 30" width="50">
                        <text x="0" y="22" font-family="Arial, sans-serif" font-size="22" font-weight="900" fill="#333" font-style="italic">UPI</text>
                        <path d="M60 10 L70 10 L65 20 Z" fill="#ff8a00"/>
                    </svg>
                </div>
            </div>
        </div>
        <div class="scan-text">SCAN WITH ANY UPI APP</div>

        <div class="details-list">
            <div class="detail-row">
                <span class="detail-label">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                    Merchant
                </span>
                <span class="detail-value">GOKUxFAMAAP</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
                    UPI ID
                </span>
                <span class="detail-value">
                    <?= htmlspecialchars($upi_id) ?>
                    <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($upi_id) ?>')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                    </button>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
                    Expires in
                </span>
                <span class="timer-badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span id="timer">10:00</span> min
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
                    Order ID
                </span>
                <span class="detail-value">
                    <?= htmlspecialchars($orderId) ?>
                    <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($orderId) ?>')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                    </button>
                </span>
            </div>
        </div>

        <!-- Inputs -->
        <div class="input-group">
            <label class="input-label">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#2563eb"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm-5 14H4v-2h11v2zm3-4H4v-2h14v2zm0-4H4V8h14v2z"/></svg>
                UTR / Reference Number
            </label>
            <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                <input type="text" id="utrInput" placeholder="Enter UTR / Reference Number" autocomplete="off" style="text-transform: uppercase;">
            </div>
        </div>

        <div class="input-group">
            <label class="input-label">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#2563eb"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm-5 14H4v-2h11v2zm3-4H4v-2h14v2zm0-4H4V8h14v2z"/></svg>
                Transaction ID (Optional)
            </label>
            <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                <input type="text" id="txnInput" placeholder="Enter Transaction ID (Optional)" autocomplete="off" style="text-transform: uppercase;">
            </div>
        </div>

        <button class="verify-btn" id="verifyBtn" onclick="submitUTR()">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            Verify Manually
        </button>

        <div class="info-text">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="#2563eb"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
            Make sure payment is completed before verifying.
        </div>
    </div>
</div>

<div id="toast">Copied to clipboard!</div>

<script>
    const orderId = <?= json_encode($orderId) ?>;
    const upiUri = <?= json_encode($upiUri) ?>;
    
    // 1. Generate QR
    new QRCode(document.getElementById("qrcode"), {
        text: upiUri,
        width: 180,
        height: 180,
        colorDark : "#0f172a",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });

    // 2. Timer Logic (10 Mins Countdown)
    let timeLeft = 600; // 10 mins in seconds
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

    // 3. Polling Background Check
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

    // 4. Copy Function
    function copyText(text) {
        navigator.clipboard.writeText(text);
        const toast = document.getElementById("toast");
        toast.className = "show";
        setTimeout(function(){ toast.className = toast.className.replace("show", ""); }, 3000);
    }

    // 5. Submit UTR
    async function submitUTR() {
        let utr = document.getElementById('utrInput').value.trim().toUpperCase();
        let txn = document.getElementById('txnInput').value.trim().toUpperCase();
        
        // Jo UTR khali hoy to Transaction ID use karo
        if (!utr && txn) utr = txn;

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
                btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Verify Manually';
            }
        } catch(e) {
            alert("Network error. Please try again.");
            btn.disabled = false;
            btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Verify Manually';
        }
    }
</script>
</body>
</html>
