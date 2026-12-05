<?php
// 🔥 PHP warnings/notices ne JSON ma interfere na karvva mate error display off karo
ini_set('display_errors', 0);
error_reporting(0);

require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php'; 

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

// Gmail App Password ma space remove karo
$app_password = str_replace(' ', '', $app_password);

if (empty($gmail) || empty($upi_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Gmail ane UPI ID banne bharva jaruri che.']);
    exit;
}

function _encrypt_pass($data) {
    $cipher    = "aes-256-cbc";
    $keyString = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
    $key       = hash('sha256', $keyString, true);
    $iv        = random_bytes(openssl_cipher_iv_length($cipher));
    $enc       = openssl_encrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv) . ':' . base64_encode($enc);
}

$uid = $user['uid'];

try {
    $settingsData = [
        'gmail'        => $gmail,
        'upi_id'       => $upi_id,
        'connected_at' => time(),
        'status'       => 'active',
    ];

    if (!empty($app_password)) {
        $settingsData['app_password'] = _encrypt_pass($app_password);
    }

    // 🔥 Admin SDK thi data save karo
    $database->getReference('users/' . $uid . '/settings')->update($settingsData);
    $database->getReference('users/' . $uid . '/status')->set('active');

    echo json_encode(['ok' => true, 'message' => 'Account connected successfully!']);

} catch (\Throwable $e) {
    http_response_code(500);
    // Asli error ne JSON ma return karo
    echo json_encode([
        'error'   => 'Database save failed',
        'details' => $e->getMessage(),
    ]);
}
