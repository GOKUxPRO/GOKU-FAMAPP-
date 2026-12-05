<?php
require_once __DIR__ . '/../config.php';
$orderId = $_GET['order_id'] ?? '';

$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch  = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$order = json_decode(curl_exec($ch), true);
curl_close($ch);

// ★ Accept legacy 'completed' too
$status = $order['status'] ?? '';
if (!$order || !in_array($status, ['paid', 'completed'], true)) {
    header("Location: /failed.php?order_id=" . urlencode($orderId));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - FamGateway</title>
    <style>
        * { box-sizing: border-box; font-family: system-ui, sans-serif; }
        body { background: #0f172a; color: #e2e8f0; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        .card { background: #1e293b; padding: 2.5rem; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.5); text-align: center; max-width: 400px; width: 100%; border: 1px solid #334155; }
        .icon-box { width: 80px; height: 80px; background: rgba(34, 197, 94, 0.2); color: #4ade80; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .icon-box svg { width: 40px; height: 40px; }
        h1 { color: #fff; margin: 0 0 10px; font-size: 24px; }
        p { color: #94a3b8; margin: 0 0 20px; font-size: 14px; }
        .details { background: #0f172a; border-radius: 12px; padding: 15px; text-align: left; margin-bottom: 20px; }
        .row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .row:last-child { margin-bottom: 0; }
        .row span:first-child { color: #94a3b8; }
        .row span:last-child { color: #fff; font-weight: 600; font-family: monospace; }
        .btn { display: inline-block; background: #3b82f6; color: white; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; width: 100%; transition: 0.2s; }
        .btn:hover { background: #2563eb; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon-box">
            <svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
        </div>
        <h1>Payment Successful!</h1>
        <p>Tamaru payment safaltapoorvak poorn thai gayu che.</p>

        <div class="details">
            <div class="row"><span>Amount Paid</span><span>₹<?= htmlspecialchars($order['amount'] ?? '-') ?></span></div>
            <div class="row"><span>Order ID</span><span><?= htmlspecialchars($orderId) ?></span></div>
            <div class="row"><span>UTR Number</span><span><?= htmlspecialchars($order['utr'] ?? 'Processing...') ?></span></div>
        </div>

        <a href="/" class="btn">Back to Home</a>
    </div>
</body>
</html>
