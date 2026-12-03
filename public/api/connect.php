<?php
require_once __DIR__ . '/../../src/auth.php';
header('Content-Type: application/json');

// 1. ચેક કરો કે યુઝર લોગિન છે
$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// 2. ફ્રન્ટએન્ડમાંથી ડેટા મેળવો
$data = json_decode(file_get_contents('php://input'), true);
$gmail = trim($data['gmail'] ?? '');
$app_password = trim($data['app_password'] ?? '');
$upi_id = trim($data['upi_id'] ?? '');

// 3. વેલિડેશન (Gmail અને UPI ID ફરજિયાત છે, પાસવર્ડ ઓપ્શનલ છે)
if (empty($gmail) || empty($upi_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Gmail અને UPI ID બંને ભરવા જરૂરી છે.']);
    exit;
}

$uid = $user['uid'];
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '/settings.json';

// 4. ડેટા તૈયાર કરો
$settingsData = [
    'gmail' => $gmail,
    'upi_id' => $upi_id,
    'connected_at' => time()
];

// 5. જો યુઝરે નવો પાસવર્ડ લખ્યો હોય તો જ એન્ક્રિપ્ટ કરીને ઉમેરો
// (જો ખાલી હોય તો જૂનો પાસવર્ડ ડેટાબેઝમાં જ રહેશે)
if (!empty($app_password)) {
    // એન્ક્રિપ્શન કી (config.php માંથી)
    $encryption_key = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
    
    // AES-256-CBC એન્ક્રિપ્શન
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted_password = openssl_encrypt($app_password, 'aes-256-cbc', $encryption_key, 0, $iv);
    
    // IV ને પાસવર્ડ સાથે જોડીને સેવ કરો જેથી પાછળથી ડિક્રિપ્ટ કરી શકાય
    $settingsData['app_password'] = base64_encode($encrypted_password . '::' . $iv);
}

// 6. Firebase માં PATCH રિકવેસ્ટ મોકલો
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => 'PATCH', // PATCH એટલે જે નવો ડેટા છે એ જ અપડેટ થાય, જૂનો બાકીનો ડેટા સેવ રહે
    CURLOPT_POSTFIELDS     => json_encode($settingsData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 10,
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

// 7. રિસ્પોન્સ પાછો આપો
if ($http_code >= 200 && $http_code < 300) {
    echo json_encode(['ok' => true, 'message' => 'Account connected successfully!']);
} else {
    http_response_code(500);
    echo json_encode([
        'error' => 'Database save failed', 
        'details' => $curl_error ? $curl_error : $response
    ]);
}
