<?php
require_once __DIR__ . '/../../src/auth.php';
header('Content-Type: application/json');

$user = require_auth(); // યુઝર લોગિન હોવો જોઈએ

$amount = $_GET['amount'] ?? '';
if (empty($amount)) {
    http_response_code(400);
    echo json_encode(['error' => 'Amount required']);
    exit;
}

// ડેટાબેઝમાંથી યુઝરની UPI ID મેળવો
$uid = $user['uid'];
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '/settings/upi_id.json';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$upi_id = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($upi_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Please connect your FamPay UPI ID in settings first.']);
    exit;
}

// 1. યુનિક ઓર્ડર ID બનાવો
$orderId = 'order_' . strtoupper(bin2hex(random_bytes(3)));

// 2. UPI લિંક બનાવો
$upiUri = "upi://pay?pa=" . urlencode($upi_id) . "&pn=FamGateway&am=" . urlencode($amount) . "&cu=INR";

// 3. QR કોડની ઇમેજ URL બનાવો
$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upiUri);

// 4. ડેટાબેઝમાં ઓર્ડર સેવ કરો
$orderData = [
    'order_id'   => $orderId,
    'user_uid'   => $uid,
    'amount'     => $amount,
    'status'     => 'pending',
    'created_at' => time(),
    'qr_url'     => $qrUrl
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
    'upi_link' => $upiUri
]);
