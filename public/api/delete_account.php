<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
header('Content-Type: application/json');

$user = require_auth();
$uid = $user['uid'];
$data = json_decode(file_get_contents('php://input'), true);

$accId = $data['acc_id'] ?? '';

if (empty($accId)) {
    echo json_encode(['error' => 'Account ID missing']); exit;
}

try {
    $database->getReference("users/$uid/accounts/$accId")->remove();
    echo json_encode(['ok' => true]);
} catch (\Throwable $e) {
    echo json_encode(['error' => 'Failed to delete account']);
}
