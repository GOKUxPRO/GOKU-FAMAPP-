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
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
curl_close($ch);

$order = json_decode($response, true);

if (!$order) {
    echo json_encode(['status' => 'not_found']);
    exit;
}

$rawStatus = $order['status'] ?? 'pending';

// ★ Normalize: legacy 'completed' → 'paid' (UI expects 'paid')
$status = in_array($rawStatus, ['paid', 'completed'], true) ? 'paid' : $rawStatus;

echo json_encode([
    'status' => $status,
    'utr'    => $order['utr'] ?? null,
]);
