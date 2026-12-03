<?php
require_once __DIR__ . '/../../src/auth.php';
header('Content-Type: application/json');

$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$gmail = $data['gmail'] ?? '';
$app_password = $data['app_password'] ?? '';
$upi_id = $data['upi_id'] ?? '';

if (empty($gmail) || empty($app_password) || empty($upi_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Badhu jaruri che.']);
    exit;
}

// પાસવર્ડ એન્ક્રિપ્ટ કરો (db.php માં જે ફંક્શન હોય એ વાપરવું, અથવા સિમ્પલ રીતે આ)
// સિક્યોરિટી માટે ENCRYPTION_KEY config.php માંથી આવે છે
$encryption_key = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
$iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
$encrypted_password = openssl_encrypt($app_password, 'aes-256-cbc', $encryption_key, 0, $iv);
$encrypted_password = base64_encode($encrypted_password . '::' . $iv);

// Firebase માં સેવ કરો
$uid = $user['uid'];
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '/settings.json';

$settingsData = [
    'gmail' => $gmail,
    'app_password' => $encrypted_password,
    'upi_id' => $upi_id,
    'connected_at' => time()
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => 'PATCH', // PATCH એટલે જૂનો ડેટા રહેવા દે, નવો ઉમેરે
    CURLOPT_POSTFIELDS     => json_encode($settingsData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 10,
]);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code >= 200 && $http_code < 300) {
    echo json_encode(['ok' => true, 'message' => 'Connected successfully']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Database save failed']);
}
