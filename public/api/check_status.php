<?php
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

$orderId = $_GET['order_id'] ?? '';

if (empty($orderId)) {
    echo json_encode(['error' => 'Missing order_id']);
    exit;
}

$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$order = json_decode($response, true);

if (!$order) {
    echo json_encode(['status' => 'not_found']);
    exit;
}

echo json_encode([
    'status' => $order['status'] ?? 'pending',
    'utr'    => $order['utr'] ?? null
]);
