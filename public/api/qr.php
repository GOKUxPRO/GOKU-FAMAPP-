<?php
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

// 1. પેરામીટર્સ મેળવો
$apiKey = $_GET['api_key'] ?? '';
$amount = $_GET['amount'] ?? '';

if (empty($apiKey) || empty($amount)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters: api_key and amount are required']);
    exit;
}

// 2. ફાયરબેઝમાંથી બધા યુઝર્સ લાવો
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

// 3. લૂપ ચલાવીને API Key મેચ કરો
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

// 4. યુઝરની UPI ID અને Merchant Name મેળવો
$upi_id = $userData['upi_id'] ?? ($userData['settings']['upi_id'] ?? '');
$merchant_name = $userData['merchant_name'] ?? ($userData['settings']['merchant_name'] ?? 'GOKUxFAMAAP');

if (empty($upi_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'User has not connected FamPay UPI ID in settings']);
    exit;
}

// 5. યુનિક ઓર્ડર ID બનાવો
$orderId = 'order_' . strtoupper(bin2hex(random_bytes(3)));

// 6. UPI લિંક બનાવો (🔥 હવે અહીં ડાયનેમિક મર્ચન્ટ નેમ આવશે)
$upiUri = "upi://pay?pa=" . urlencode($upi_id) . "&pn=" . urlencode($merchant_name) . "&am=" . urlencode((string)$amount) . "&cu=INR";

// QR ઇમેજ બનાવવા માટે લિંકને એન્કોડ કરવી પડે
$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upiUri);

// 7. ડેટાબેઝમાં ઓર્ડર સેવ કરો
$orderData = [
    'order_id'      => $orderId,
    'user_uid'      => $uid,
    'upi_id'        => $upi_id,
    'merchant_name' => $merchant_name, // 🔥 ઓર્ડરમાં પણ સેવ કરો
    'amount'        => $amount,
    'status'        => 'pending',
    'created_at'    => time(),
    'qr_url'        => $qrUrl,
    'upi_link'      => $upiUri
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

// 8. રિસ્પોન્સ પાછો આપો
echo json_encode([
    'status'        => 'success',
    'order_id'      => $orderId,
    'upi_id'        => $upi_id,
    'merchant_name' => $merchant_name, // 🔥 રિસ્પોન્સમાં પણ મોકલો
    'qr_url'        => $qrUrl,
    'upi_link'      => $upiUri
]);
