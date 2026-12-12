<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
header('Content-Type: application/json');

$user = require_auth();
$uid  = $user['uid'];
$data = json_decode(file_get_contents('php://input'), true) ?: [];

$accId    = !empty($data['acc_id']) ? $data['acc_id'] : ('acc_' . time());
$email    = trim($data['email']    ?? '');
$pass     = preg_replace('/\s+/', '', $data['password'] ?? ''); // 🔥 strip spaces
$upi      = trim($data['upi']      ?? '');
$merchant = trim($data['merchant'] ?? '');
$priority = (int)($data['priority'] ?? 1);

if (empty($email) || empty($upi) || empty($merchant)) {
    echo json_encode(['error' => 'Email, UPI ID, and Merchant Name cannot be empty.']); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['error' => 'Invalid Email format.']); exit;
}
if (!empty($pass) && strlen($pass) !== 16) {
    echo json_encode(['error' => 'App Password must be exactly 16 characters.']); exit;
}

try {
    $existing = $database->getReference("users/$uid/accounts/$accId")->getValue();

    $accData = [
        'email'    => $email,
        'upi'      => $upi,
        'merchant' => $merchant,
        'priority' => $priority,
    ];

    if (!empty($pass)) {
        $accData['password'] = encrypt_pass($pass);
    } elseif (!$existing) {
        echo json_encode(['error' => 'App Password is required for a new account.']); exit;
    }

    if (!$existing) {
        $accData['payment_count'] = 0;
        $accData['created_at']    = time();
    }

    $database->getReference("users/$uid/accounts/$accId")->update($accData);

    // If primary, demote others
    if ($priority === 1) {
        $allAccs = $database->getReference("users/$uid/accounts")->getValue() ?: [];
        foreach ($allAccs as $id => $acc) {
            if ($id !== $accId && ($acc['priority'] ?? 1) === 1) {
                $database->getReference("users/$uid/accounts/$id/priority")->set(2);
            }
        }
    }

    echo json_encode(['ok' => true]);
} catch (\Throwable $e) {
    echo json_encode(['error' => 'Firebase Error: ' . $e->getMessage()]);
}
