<?php
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

$apiKey = $_GET['api_key'] ?? '';
$amount = $_GET['amount'] ?? '';

if (empty($apiKey) || empty($amount) || !is_numeric($amount) || $amount <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing/invalid parameters: api_key and amount required']);
    exit;
}

$usersUrl = rtrim(FIREBASE_DB_URL, '/') . '/users.json';
$ch = curl_init($usersUrl);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
$response = curl_exec($ch);
curl_close($ch);
$allUsers = json_decode($response, true);

if (!is_array($allUsers)) {
    http_response_code(500);
    echo json_encode(['error' => 'Database query failed. Check Firebase rules.']);
    exit;
}

$userData = null; $uid = null;
foreach ($allUsers as $userId => $user) {
    if (isset($user['api_key']) && hash_equals((string)$user['api_key'], (string)$apiKey)) {
        $userData = $user; $uid = $userId; break;
    }
}

if (!$userData) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API Key']);
    exit;
}

// 🔥 Use multi-account selection like api.php
$accounts = $userData['accounts'] ?? [];
$settings = $userData['settings'] ?? [];
$upi_id       = $userData['upi_id']        ?? ($settings['upi_id']        ?? '');
$merchantName = $userData['merchant_name'] ?? ($settings['merchant_name'] ?? 'FamGateway');

if (!empty($accounts)) {
    $best = null; $minCount = PHP_INT_MAX;
    foreach ($accounts as $accId => $acc) {
        if (empty($acc['upi'])) continue;
        $count = (int)($acc['payment_count'] ?? 0);
        $prio  = (int)($acc['priority']      ?? 99);
        if ($count < 8 && $prio < ($best['priority'] ?? 999)) {
            $acc['id'] = $accId; $best = $acc; $best['priority'] = $prio;
        }
        if ($count < $minCount) { $minCount = $count; }
    }
    if ($best) { $upi_id = $best['upi']; $merchantName = $best['merchant'] ?? $merchantName; }
}

if (empty($upi_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'User has not connected UPI ID in settings']);
    exit;
}

$orderId = 'ORD' . strtoupper(bin2hex(random_bytes(6)));
$upiUri  = "upi://pay?pa=" . urlencode($upi_id) . "&pn=" . urlencode($merchantName) . "&am=" . urlencode((string)$amount) . "&cu=INR";
$qrUrl   = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upiUri);

$orderData = [
    'order_id'      => $orderId,
    'user_id'       => $uid,
    'amount'        => $amount,
    'upi_id'        => $upi_id,
    'merchant_name' => $merchantName,
    'status'        => 'pending',
    'created_at'    => time(),
    'qr_url'        => $qrUrl,
    'upi_link'      => $upiUri,
];

$orderUrl = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . $orderId . '.json';
$ch = curl_init($orderUrl);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => 'PUT',
    CURLOPT_POSTFIELDS     => json_encode($orderData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
]);
curl_exec($ch);
curl_close($ch);

echo json_encode([
    'status'   => 'success',
    'order_id' => $orderId,
    'upi_id'   => $upi_id,
    'qr_url'   => $qrUrl,
    'upi_link' => $upiUri,
]);
