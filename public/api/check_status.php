<?php
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

$orderId = $_GET['order_id'] ?? '';
if (empty($orderId)) {
    echo json_encode(['error' => 'Missing order_id']);
    exit;
}

$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch  = curl_init($url);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
$response = curl_exec($ch);
curl_close($ch);

$order = json_decode($response, true);

if (!$order) {
    echo json_encode(['status' => 'not_found']);
    exit;
}

$status    = $order['status']    ?? 'pending';
$createdAt = (int)($order['created_at'] ?? time());

// Inline expiry check (in case worker is down)
if ($status === 'pending' && (time() - $createdAt) > 600) {
    $status = 'expired';
    // Best-effort DB update
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'PATCH',
        CURLOPT_POSTFIELDS     => json_encode(['status' => 'expired']),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    ]);
    @curl_exec($ch);
    curl_close($ch);
}

echo json_encode([
    'status' => $status,
    'utr'    => $order['utr'] ?? null,
]);
