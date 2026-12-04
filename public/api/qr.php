<?php
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

$apiKey = $_GET['api_key'] ?? '';
$amount = $_GET['amount'] ?? '';

if (empty($apiKey) || empty($amount)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters: api_key and amount are required']);
    exit;
}

// 🔥 ફેરફાર: orderBy વાપરવાને બદલે આપણે બધા યુઝર્સ લાવીશું અને લૂપ ચલાવીશું
$usersUrl = rtrim(FIREBASE_DB_URL, '/') . '/users.json';
$ch = curl_init($usersUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$allUsers = json_decode($response, true);

if (!is_array($allUsers)) {
    http_response_code(500);
    echo json_encode(['error' => 'Database query failed. Check Firebase rules.']);
    exit;
}

$userData = null;
$uid = null;

// બધા યુઝર્સમાં લૂપ ચલાવો અને API Key મેચ કરો
foreach ($allUsers as $userId => $user) {
    if (isset($user['api_key']) && $user['api_key'] === $apiKey) {
        $userData = $user;
        $uid = $userId;
        break;
    }
}

if (!$userData) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API Key']);
    exit;
}

$upi_id = $userData['settings']['upi_id'] ?? '';

if (empty($upi_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'User has not connected FamPay UPI ID in settings']);
    exit;
}

// 1. યુનિક ઓર્ડર ID બનાવો
$orderId = 'order_' . strtoupper(bin2hex(random_bytes(3)));

// 2. UPI લિંક અને QR બનાવો
$upiUri = "upi://pay?pa=" . urlencode($upi_id) . "&pn=FamGateway&am=" . urlencode($amount) . "&cu=INR";
$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upiUri);

// 3. ડેટાબેઝમાં ઓર્ડર સેવ કરો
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

// 4. રિસ્પોન્સ પાછો આપો
echo json_encode([
    'status'   => 'success',
    'order_id' => $orderId,
    'upi_id'   => $upi_id,
    'qr_url'   => $qrUrl,
    'upi_link' => $upiUri
]);
