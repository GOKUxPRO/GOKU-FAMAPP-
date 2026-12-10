<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
header('Content-Type: application/json');

$user = require_auth();
$uid = $user['uid'];
$data = json_decode(file_get_contents('php://input'), true);

$action = $data['action'] ?? 'add';
$accId = $data['acc_id'] ?? ('acc_' . time()); // Jo navu hoy to navi ID banavshe
$email = trim($data['email'] ?? '');
$pass = trim($data['password'] ?? '');
$upi = trim($data['upi'] ?? '');
$merchant = trim($data['merchant'] ?? '');
$priority = (int)($data['priority'] ?? 1); // 1 = Primary

if (empty($email) || empty($upi) || empty($merchant)) {
    echo json_encode(['error' => 'Email, UPI ID ane Merchant Name jaruri che.']); exit;
}

try {
    $accData = [
        'email' => $email,
        'upi' => $upi,
        'merchant' => $merchant,
        'priority' => $priority
    ];

    // Jo password nakhyo hoy to j encrypt karo (Edit vakhte khali hoy shke)
    if (!empty($pass)) {
        $accData['password'] = encrypt_pass($pass);
    }

    $database->getReference("users/$uid/accounts/$accId")->update($accData);

    // Jo aa Primary (1) set karyu hoy, to bija badha na priority +1 karo (mate ke 1 j primary rahe)
    if ($priority === 1) {
        $allAccs = $database->getReference("users/$uid/accounts")->getValue() ?: [];
        foreach ($allAccs as $id => $acc) {
            if ($id !== $accId && ($acc['priority'] ?? 1) === 1) {
                $database->getReference("users/$uid/accounts/$id/priority")->set(2); // Juna primary ne secondary banavo
            }
        }
    }

    echo json_encode(['ok' => true, 'message' => 'Account saved!', 'acc_id' => $accId]);
} catch (\Throwable $e) {
    echo json_encode(['error' => 'Failed to save account']);
}
