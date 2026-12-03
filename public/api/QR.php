<?php
// બે ફોલ્ડર પાછળ જઈને config લોડ કરો
require_once __DIR__ . '/../../config.php';

// JSON રિસ્પોન્સ હેડર
header('Content-Type: application/json');

// યુઝર તરફથી આવતા પેરામીટર્સ ચેક કરો
$upi = $_GET['upi'] ?? '';
$amount = $_GET['amount'] ?? '';
$apiKey = $_GET['api_key'] ?? '';

// જો કોઈ પેરામીટર ખૂટતું હોય તો એરર આપો
if (empty($upi) || empty($amount) || empty($apiKey)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters. Required: upi, amount, api_key']);
    exit;
}

// TODO: અહીં તમારે API Key ચેક કરવાની જરૂર છે (Firebase માંથી)
// હાલ પૂરતું આપણે ધારી લઈએ છીએ કે API Key સાચી છે.
if (strpos($apiKey, 'gk_') !== 0) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API Key']);
    exit;
}

// 1. યુનિક ઓર્ડર ID બનાવો
$orderId = 'order_' . strtoupper(bin2hex(random_bytes(3)));

// 2. UPI લિંક બનાવો (જેનાથી QR કોડ બનશે)
$upiUri = "upi://pay?pa=" . urlencode($upi) . "&pn=FamGateway&am=" . urlencode($amount) . "&cu=INR";

// 3. QR કોડની ઇમેજ URL બનાવો (ફ્રી API વાપરીને)
$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upiUri);

// 4. ડેટાબેઝમાં ઓર્ડર સેવ કરો (Firebase Realtime Database)
$orderData = [
    'order_id'   => $orderId,
    'upi_id'     => $upi,
    'amount'     => $amount,
    'status'     => 'pending', // શરૂઆતમાં પેન્ડિંગ રહેશે
    'created_at' => time(),
    'qr_url'     => $qrUrl
];

// Firebase માં PATCH રિકવેસ્ટ મોકલો
$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . $orderId . '.json';
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => 'PUT',
    CURLOPT_POSTFIELDS     => json_encode($orderData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 10,
]);
curl_exec($ch);
curl_close($ch);

// 5. યુઝરને સક્સેસ રિસ્પોન્સ પાછો આપો
echo json_encode([
    'status'   => 'success',
    'order_id' => $orderId,
    'qr_url'   => $qrUrl,
    'upi_link' => $upiUri
]);
