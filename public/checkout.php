<?php
require_once __DIR__ . '/../config.php';
$orderId = $_GET['order_id'] ?? '';

if (empty($orderId)) {
    die("Order ID is missing!");
}

// Load order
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

// ★ Fallback: if order has no upi_id but has user_id, fetch from user
if (empty($upi_id) && !empty($order['user_id'])) {
    $uUrl = rtrim(FIREBASE_DB_URL, '/') . '/users/' . urlencode($order['user_id']) . '.json';
    $ch   = curl_init($uUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $userData = json_decode(curl_exec($ch), true);
    curl_close($ch);
    $upi_id = $userData['upi_id'] ?? ($userData['settings']['upi_id'] ?? '');
}

// ★ BUG #9 FIX: URL-encode all query params (handles @, spaces, etc.)
$upiUri = "upi://pay"
    . "?pa=" . urlencode($upi_id)
    . "&pn=" . urlencode("FamGateway")
    . "&am=" . urlencode((string)$amount)
    . "&cu=INR";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay ₹<?= htmlspecialchars($amount) ?> - FamGateway</title>
    <style>
        * { box-sizing: border-box; font-family: system-ui, -apple-system, sans-serif; }
        body { background: #0f172a; color: #e2e8f0; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        .card { background: #1e293b; padding: 2rem; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.5); text-align: center; max-width: 400px; width: 100%; border: 1px solid #334155; }
        .header { margin-bottom: 20px; }
        .status-badge { display: inline-block; background: #fef08a; color: #854d0e; padding: 6px 16px; border-radius: 99px; font-weight: 700; font-size: 12px; letter-spacing: 0.5px; animation: pulse 2s infinite; }
        .amount-label { font-size: 14px; color: #94a3b8; margin-top: 20px; }
        .amount { font-size: 40px; font-weight: 800; color: #fff; margin: 5px 0 20px; }
        #qrcode { background: #fff; padding: 15px; border-radius: 16px; display: inline-block; margin-bottom: 20px; }
        #qrcode img, #qrcode canvas { display: block; }
        .upi-box { background: #0f172a; padding: 12px; border-radius: 10px; font-family: monospace; font-size: 14px; border: 1px dashed #475569; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .copy-btn { background: #3b82f6; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: bold; }
        .loading-text { color: #60a5fa; font-size: 14px; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .spinner { width: 16px; height: 16px; border: 2px solid #60a5fa; border-top-color: transparent; border-radius: 50%; animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.6; } }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <div class="status-badge" id="statusBadge">WAITING FOR PAYMENT</div>
        </div>

        <div class="amount-label">Amount to pay</div>
        <div class="amount">₹<?= htmlspecialchars($amount) ?></div>

        <div id="qrcode"></div>

        <div class="upi-box">
            <span><?= htmlspecialchars($upi_id) ?></span>
            <button class="copy-btn" onclick="copyUpi('<?= htmlspecialchars($upi_id, ENT_QUOTES) ?>')">COPY</button>
        </div>

        <div class="loading-text">
            <div class="spinner"></div>
            <span>Checking payment status...</span>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        var upiLink = <?= json_encode($upiUri) ?>;
        new QRCode(document.getElementById("qrcode"), {
            text: upiLink,
            width: 220,
            height: 220,
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.M
        });

        const orderId = <?= json_encode($orderId) ?>;
        const checkStatus = setInterval(() => {
            fetch(`/api/check_status.php?order_id=${encodeURIComponent(orderId)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'paid') {
                        clearInterval(checkStatus);
                        document.getElementById('statusBadge').innerText = "PAYMENT RECEIVED";
                        document.getElementById('statusBadge').style.background = "#bbf7d0";
                        document.getElementById('statusBadge').style.color = "#166534";
                        window.location.href = `/success.php?order_id=${encodeURIComponent(orderId)}`;
                    } else if (data.status === 'failed') {
                        clearInterval(checkStatus);
                        window.location.href = `/failed.php?order_id=${encodeURIComponent(orderId)}`;
                    }
                })
                .catch(err => console.log("Checking...", err));
        }, 3000);

        function copyUpi(upi) {
            navigator.clipboard.writeText(upi);
            alert("UPI ID Copied!");
        }
    </script>
</body>
</html>
