<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
header('Content-Type: application/json');

$user = require_auth();
$uid = $user['uid'];
$data = json_decode(file_get_contents('php://input'), true);

$token = trim($data['telegram_bot_token'] ?? '');
$chatId = trim($data['telegram_chat_id'] ?? '');

try {
    $database->getReference("users/$uid")->update([
        'telegram_bot_token' => $token,
        'telegram_chat_id' => $chatId
    ]);
    echo json_encode(['ok' => true]);
} catch (\Throwable $e) {
    echo json_encode(['error' => 'Failed to save: ' . $e->getMessage()]);
}
