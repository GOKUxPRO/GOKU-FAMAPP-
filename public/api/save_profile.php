<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
header('Content-Type: application/json');

$user = require_auth();
$uid = $user['uid'];
$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['name']) || empty($data['whatsapp']) || empty($data['pincode'])) {
    echo json_encode(['error' => 'All fields are required']); exit;
}

try {
    $database->getReference('users/' . $uid . '/profile')->update([
        'name' => $data['name'],
        'whatsapp' => $data['whatsapp'],
        'pincode' => $data['pincode']
    ]);
    echo json_encode(['success' => true]);
} catch (\Throwable $e) {
    echo json_encode(['error' => 'Failed to save']);
}
