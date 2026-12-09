<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/webhook.php';
require_once __DIR__ . '/../../db.php';

header('Content-Type: application/json');

$user = current_user();
if (!$user) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$uid = $user['uid'];
$u   = $database->getReference('users/' . $uid)->getValue() ?: [];

$url    = $u['webhook_url']    ?? ($u['settings']['webhook_url']    ?? '');
$secret = $u['webhook_secret'] ?? ($u['settings']['webhook_secret'] ?? '');

if (!$url) {
    echo json_encode(['error' => 'Webhook URL not set. Save settings first.']);
    exit;
}

$payload = [
    'event'         => 'webhook.test',
    'order_id'      => 'TEST_' . strtoupper(substr(uniqid(), -6)),
    'amount'        => 1.00,
    'utr'           => 'TEST_UTR_123',
    'status'        => 'paid',
    'paid_at'       => time(),
    'merchant_name' => $u['merchant_name'] ?? ($u['settings']['merchant_name'] ?? 'GOKUXFAMAAP'),
    'user_id'       => $uid,
    'verified_via'  => 'test',
];

$result = fire_webhook($url, $secret, $payload, 1);
echo json_encode($result);
