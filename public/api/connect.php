<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$data         = json_decode(file_get_contents('php://input'), true);
$gmail        = trim($data['gmail']        ?? '');
$app_password = trim($data['app_password'] ?? '');
$upi_id       = trim($data['upi_id']       ?? '');

// 🔥 FIX: Gmail App Password ma space hoy che (e.g. "abcd efgh ijkl mnop"), tene remove karo
$app_password = str_replace(' ', '', $app_password);

if (empty($gmail) || empty($upi_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Gmail ane UPI ID banne bharva jaruri che.']);
    exit;
}

/**
 * BUG #1 FIX — must match db.php::encrypt_pass() EXACTLY.
 * Format: base64(iv) : base64(cipher_raw)
 * Key   : sha256(ENCRYPTION_KEY, true)
 */
function _encrypt_pass($data) {
    $cipher    = "aes-256-cbc";
    $keyString = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
    $key       = hash('sha256', $keyString, true);
    $iv        = random_bytes(openssl_cipher_iv_length($cipher));
    $enc       = openssl_encrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv) . ':' . base64_encode($enc);
}

$uid = $user['uid'];
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '/settings.json';

$settingsData = [
    'gmail'        => $gmail,
    'upi_id'       => $upi_id,
    'connected_at' => time(),
    'status'       => 'active',   // 🎯 Worker requires this
];

// Encrypt only if user provided a new password
if (!empty($app_password)) {
    $settingsData['app_password'] = _encrypt_pass($app_password);
}

// 1. Save settings under /settings/
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => 'PATCH',
    CURLOPT_POSTFIELDS     => json_encode($settingsData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 10,
]);

$response   = curl_exec($ch);
$http_code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

// 2. Also set top-level status (Worker checks users/{uid}/status)
$statusCh = curl_init(rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '.json');
curl_setopt_array($statusCh, [
    CURLOPT_CUSTOMREQUEST  => 'PATCH',
    CURLOPT_POSTFIELDS     => json_encode(['status' => 'active']),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 10,
]);
curl_exec($statusCh);
curl_close($statusCh);

if ($http_code >= 200 && $http_code < 300) {
    echo json_encode(['ok' => true, 'message' => 'Account connected successfully!']);
} else {
    http_response_code(500);
    echo json_encode([
        'error'   => 'Database save failed',
        'details' => $curl_error ?: $response,
    ]);
}
