<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../db.php';

header('Content-Type: application/json');

$user = current_user();
if (!$user) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$uid  = $user['uid'];
$data = json_decode(file_get_contents('php://input'), true) ?: [];

$webhookUrl    = trim($data['webhook_url']    ?? '');
$webhookSecret = trim($data['webhook_secret'] ?? '');

// 1. Validate URL
if (empty($webhookUrl)) {
    echo json_encode(['error' => 'Webhook URL required.']);
    exit;
}
if (!filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
    echo json_encode(['error' => 'Invalid URL format.']);
    exit;
}
$scheme = parse_url($webhookUrl, PHP_URL_SCHEME);
$host   = parse_url($webhookUrl, PHP_URL_HOST);
if ($scheme !== 'https' && !in_array($host, ['localhost', '127.0.0.1'], true)) {
    echo json_encode(['error' => 'URL must start with https://']);
    exit;
}

// 2. Save to Firebase
$update = ['webhook_url' => $webhookUrl];

// Auto-generate secret if empty
if (!empty($webhookSecret)) {
    $update['webhook_secret'] = $webhookSecret;
} else {
    $existingSecret = $database->getReference('users/' . $uid . '/webhook_secret')->getValue();
    if (!$existingSecret) {
        $update['webhook_secret'] = 'whsec_' . bin2hex(random_bytes(24));
    }
}

$database->getReference('users/' . $uid)->update($update);

echo json_encode(['ok' => true, 'secret' => $update['webhook_secret'] ?? $existingSecret]);
