<?php
require_once __DIR__ . '/../config.php';

$orderId = $_GET['order_id'] ?? '';

if (empty($orderId)) { 
    die("Order ID is missing!"); 
}

// Firebase માંથી ઓર્ડરની ડિટેલ્સ લાવો
$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch  = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$order = json_decode(curl_exec($ch), true);
curl_close($ch);

if (!$order) { 
    die("Order not found!"); 
}

$status = $order['status'] ?? 'pending';
$created_at = $order['created_at'] ?? time();
$time_passed = time() - $created_at;
$time_left = 600 - $time_passed; // 10 મિનિટ = 600 સેકન્ડ

// જો પેમેન્ટ થઈ ગયું હોય તો સીધા સક્સેસ પેજ પર મોકલો
if ($status === 'paid') {
    header("Location: /success.php?order_id=" . urlencode($orderId));
    exit;
}

// જો ટાઈમ આઉટ થઈ ગયો હોય (10 મિનિટથી વધુ) તો એક્સપાયર દેખાડો
if ($status === 'expired' || $time_passed > 600) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Link Expired - FamGateway</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Inter', sans-serif; background: #f0f7ff; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; color: #1e293b; }
            .card { background: #fff; padding: 40px; border-radius: 20px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 400px; width: 90%; }
            .icon { font-size: 50px; margin-bottom: 20px; }
            h1 { color: #ef4444; font-size: 24px; margin-bottom: 10px; }
            p { color: #64748b; font-size: 15px; margin-bottom: 25px; }
        </style>
    </head>
    <body>
        <div class="card">
            <div class="icon">⌛</div>
            <h1>Payment Link Expired</h1>
            <p>This payment link is no longer valid. It either expired (10 mins limit) or has already been paid.</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$upi_id = $order['upi_id'] ?? '';
$amount = $order['amount'] ?? '';
$merchant_name = $order['merchant_name'] ?? 'GOKUxFAMAAP';

// જો ઓર્ડરમાં UPI ID ના હોય તો યુઝરના ડેટામાંથી લાવો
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

// UPI લિંક બનાવો (અહીં urlencode વાપર્યું છે જેથી @ સચવાય)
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
        body { background: #f0f7ff; color: #1e293b; min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 10px; }
        .container { width: 100%; max-width: 400px; background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0; display: flex; flex-direction: column; transition: opacity 0.3s; position: relative; }
        
        /* Expired state CSS */
        .container.expired .qr-wrapper, .container.expired .input-group, .container.expired .verify-btn { opacity: 0.3; pointer-events: none; filter: blur(2px); }
        .expired-overlay { display: none; position: absolute; inset: 0; background: rgba(255,255,255,0.9); z-index: 10; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 20px; }
        .container.expired .expired-overlay { display: flex; }
        
        .header { padding: 15px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        
        /* 🔥 લોગો માટેનું સ્ટાઇલ */
        .brand img { height: 45px; object-fit: contain; margin-bottom: 10px; }
        
        .order-total-label { font-size: 11px; font-weight: 700; color: #64748b; letter-spacing: 0.5px; text-transform: uppercase; margin-top: 10px;}
        .order-total-amount { font-size: 32px; font-weight: 800; color: #0f172a; display: flex; align-items: baseline; gap: 5px; }
        .order-total-amount span { font-size: 14px; color: #64748b; font-weight: 600; }
        .card-body { padding: 15px 20px; display: flex; flex-direction: column; gap: 15px; }
        .qr-wrapper { display: flex; justify-content: center; margin-bottom: 5px; }
        .qr-container { padding: 10px; border: 2px dashed #cbd5e1; border-radius: 16px; position: relative; background: #fff; }
        .upi-logo-overlay { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #fff; padding: 4px; border-radius: 6px; width: 45px; display: flex; justify-content: center; }
        .upi-logo-overlay img { width: 100%; height: auto; }
        .scan-text { text-align: center; color: #2563eb; font-size: 11px; font-weight: 700; letter-spacing: 1px; margin-bottom: 5px; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #f8fafc; padding: 12px; border-radius: 12px; border: 1px solid #e2e8f0; }
        .detail-item { display: flex; flex-direction: column; gap: 3px; }
        .detail-label { color: #64748b; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .detail-value { font-weight: 700; color: #0f172a; font-size: 13px; }
        .copy-btn { background: none; border: none; cursor: pointer; color: #94a3b8; padding: 0; }
        .timer-badge { background: #e0f2fe; color: #2563eb; padding: 2px 8px; border-radius: 10px; font-weight: 700; font-size: 11px; display: inline-flex; align-items: center; gap: 4px; }
        .input-group { margin-top: 5px; }
        .input-label { font-size: 12px; font-weight: 700; color: #0f172a; margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
        .input-wrapper { position: relative; display: flex; align-items: center; }
        .input-wrapper input { width: 100%; padding: 12px 12px 12px 36px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 14px; font-weight: 600; outline: none; }
        .input-icon { position: absolute; left: 12px; fill: #94a3b8; width: 16px; height: 16px; }
        .verify-btn { width: 100%; padding: 14px; background: #3b82f6; color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; }
    </style>
</head>
<body>

<div class="container" id="mainContainer">
    <div class="header">
        <!-- 🔥 અહીં તમારો લોગો પાછો આવી ગયો છે -->
        <div class="brand">
            <img src="assets/images/logo.png" alt="FamGateway Logo">
        </div>
        <div class="order-total-label">ORDER TOTAL</div>
        <div class="order-total-amount">₹<?= htmlspecialchars($amount) ?> <span>INR</span></div>
    </div>

    <div class="card-body">
        <div class="qr-wrapper">
            <div class="qr-container">
                <div id="qrcode"></div>
                <!-- અહીં UPI નો લોગો છે (જો તમારી પાસે upi.png હોય તો) -->
                <div class="upi-logo-overlay"><img src="assets/images/upi.png" alt="UPI"></div>
            </div>
        </div>
        <div class="scan-text">SCAN WITH ANY UPI APP</div>

        <div class="details-grid">
            <div class="detail-item"><span class="detail-label">Merchant</span><span class="detail-value"><?= htmlspecialchars($merchant_name) ?></span></div>
            <div class="detail-item"><span class="detail-label">UPI ID</span><span class="detail-value"><?= htmlspecialchars($upi_id) ?></span></div>
            <div class="detail-item"><span class="detail-label">Expires in</span><span class="detail-value"><span class="timer-badge">⏱ <span id="timer">--:--</span></span></span></div>
            <div class="detail-item"><span class="detail-label">Order ID</span><span class="detail-value"><?= htmlspecialchars($orderId) ?></span></div>
        </div>

        <div class="input-group">
            <label class="input-label">UTR / Transaction ID</label>
            <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 2C9.243 2 7 4.243 7 7v3H6a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2v-8a2 2 0 00-2-2h-1V7c0-2.757-2.243-5-5-5zM9 7c0-1.654 1.346-3 3-3s3 1.346 3 3v3H9V7zm9 13H6v-8h12v8z"/></svg>
                <input type="text" id="utrInput" placeholder="Enter 12 digit UTR" autocomplete="off" style="text-transform: uppercase;">
            </div>
        </div>

        <button class="verify-btn" id="verifyBtn" onclick="submitUTR()">
            Verify Payment
        </button>
    </div>

    <!-- Overlay for Expired -->
    <div class="expired-overlay">
        <div style="font-size: 50px; margin-bottom: 15px;">⌛</div>
        <h2 style="color: #ef4444; font-size: 22px; margin-bottom: 10px;">Payment Link Expired</h2>
        <p style="color: #64748b; font-size: 14px;">Time limit (10 minutes) exceeded.</p>
    </div>
</div>

<script>
    const orderId = <?= json_encode($orderId) ?>;
    const upiUri = <?= json_encode($upiUri) ?>;
    
    // QR કોડ જનરેટ કરો
    new QRCode(document.getElementById("qrcode"), { 
        text: upiUri, 
        width: 160, 
        height: 160, 
        colorDark : "#0f172a", 
        colorLight : "#ffffff", 
        correctLevel : QRCode.CorrectLevel.H 
    });

    // ટાઈમર સેટ કરો
    let timeLeft = <?= (int)$time_left ?>; 
    const timerElement = document.getElementById('timer');
    const container = document.getElementById('mainContainer');

    function updateTimer() {
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            timerElement.innerText = "00:00";
            container.classList.add('expired');
            return;
        }
        timeLeft--;
        let m = Math.floor(timeLeft / 60);
        let s = timeLeft % 60;
        timerElement.innerText = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
    }
    
    updateTimer(); 
    const timerInterval = setInterval(updateTimer, 1000);

    // પેમેન્ટ ઓટોમેટિક ચેક કરો (દર 3 સેકન્ડે)
    const checkStatus = setInterval(() => {
        fetch(`/api/check_status.php?order_id=${encodeURIComponent(orderId)}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'paid') {
                    clearInterval(checkStatus);
                    clearInterval(timerInterval);
                    window.location.href = `/success.php?order_id=${encodeURIComponent(orderId)}`;
                } else if (data.status === 'expired') {
                    clearInterval(checkStatus);
                    clearInterval(timerInterval);
                    container.classList.add('expired');
                }
            }).catch(err => console.log("Checking...", err));
    }, 3000);

    // UTR સબમિટ કરવાનું લોજિક
    async function submitUTR() {
        let utr = document.getElementById('utrInput').value.trim().toUpperCase();
        if (utr.length < 6) { return alert("Please enter a valid UTR."); }

        const btn = document.getElementById('verifyBtn');
        btn.disabled = true; 
        btn.innerText = "Checking...";

        try {
            const res = await fetch('/api.php?action=verify_order', {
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
                btn.innerText = "Verify Payment";
            }
        } catch(e) {
            alert("Network error.");
            btn.disabled = false; 
            btn.innerText = "Verify Payment";
        }
    }
</script>
</body>
</html>
