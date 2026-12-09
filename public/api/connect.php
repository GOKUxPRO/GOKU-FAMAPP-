<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../db.php';

header('Content-Type: application/json');

$user = current_user();
if (!$user) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$uid  = $user['uid'];
$data = json_decode(file_get_contents('php://input'), true) ?: [];

$gmail         = trim($data['gmail']          ?? '');
$appPassword   = trim($data['app_password']   ?? '');
$upiId         = trim($data['upi_id']         ?? '');
$merchantName  = trim($data['merchant_name']  ?? '');
$webhookUrl    = trim($data['webhook_url']    ?? '');
$webhookSecret = trim($data['webhook_secret'] ?? '');

if (!$gmail || !$upiId || !$merchantName) {
    echo json_encode(['error' => 'Gmail, UPI ID and Merchant Name required.']);
    exit;
}

// Webhook URL validate
if ($webhookUrl !== '') {
    if (!filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
        echo json_encode(['error' => 'Invalid webhook URL.']);
        exit;
    }
    $scheme = parse_url($webhookUrl, PHP_URL_SCHEME);
    $host   = parse_url($webhookUrl, PHP_URL_HOST);
    if ($scheme !== 'https' && !in_array($host, ['localhost', '127.0.0.1'], true)) {
        echo json_encode(['error' => 'Webhook URL must be HTTPS.']);
        exit;
    }
}

$update = [
    'email'         => $gmail,
    'upi_id'        => $upiId,
    'merchant_name' => $merchantName,
    'webhook_url'   => $webhookUrl,
];

if ($appPassword !== '') {
    $update['app_password'] = encrypt_pass($appPassword);
}

// Auto-generate webhook secret if URL set and no existing secret
if ($webhookUrl !== '') {
    $existingSecret = $database->getReference('users/' . $uid . '/webhook_secret')->getValue();
    if ($webhookSecret !== '') {
        $update['webhook_secret'] = $webhookSecret;
    } elseif (!$existingSecret) {
        $update['webhook_secret'] = 'whsec_' . bin2hex(random_bytes(24));
    }
}

$database->getReference('users/' . $uid)->update($update);

echo json_encode(['ok' => true]);
