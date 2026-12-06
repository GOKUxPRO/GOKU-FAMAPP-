<?php
require_once __DIR__ . '/../../src/auth.php';
header('Content-Type: application/json');

$user = require_auth();
$uid = $user['uid'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// 1. રેન્ડમ API Key બનાવો (દા.ત. gk_a1b2c3d4e5f6...)
$apiKey = 'gk_' . bin2hex(random_bytes(16));

// 2. Firebase માં યુઝરના ડેટામાં સેવ કરો
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '/api_key.json';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => 'PUT',
    CURLOPT_POSTFIELDS     => json_encode($apiKey),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
]);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code >= 200 && $http_code < 300) {
    echo json_encode(['ok' => true, 'api_key' => $apiKey]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'API Key generate failed']);
}
