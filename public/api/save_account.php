<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
header('Content-Type: application/json');

$user = require_auth();
$uid = $user['uid'];
$data = json_decode(file_get_contents('php://input'), true);

$accId = $data['acc_id'] ?? ('acc_' . time());
$email = trim($data['email'] ?? '');
$pass = trim($data['password'] ?? '');
$upi = trim($data['upi'] ?? '');
$merchant = trim($data['merchant'] ?? '');
$priority = (int)($data['priority'] ?? 1);

// Strict Validation
if (empty($email) || empty($upi) || empty($merchant)) {
    echo json_encode(['error' => 'Email, UPI ID, and Merchant Name cannot be empty.']); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['error' => 'Invalid Email format.']); exit;
}

try {
    // Check if account already exists to avoid overwriting payment_count
    $existing = $database->getReference("users/$uid/accounts/$accId")->getValue();
    
    $accData = [
        'email' => $email,
        'upi' => $upi,
        'merchant' => $merchant,
        'priority' => $priority
    ];

    if (!empty($pass)) {
        $accData['password'] = encrypt_pass($pass);
    }

    // Initialize payment count if new account
    if (!$existing) {
        $accData['payment_count'] = 0;
        $accData['created_at'] = time();
    }

    $database->getReference("users/$uid/accounts/$accId")->update($accData);

    // Ensure only one primary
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
    echo json_encode(['error' => 'Failed to save account: ' . $e->getMessage()]);
}
