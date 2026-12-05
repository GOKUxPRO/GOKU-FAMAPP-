<?php
require_once __DIR__ . '/../../src/auth.php';
header('Content-Type: application/json');

$user = require_auth();
$uid  = $user['uid'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['error' => 'Method not allowed']); exit;
}

$apiKey = 'gk_' . bin2hex(random_bytes(16));
$base   = rtrim(FIREBASE_DB_URL, '/');

// 1) users/{uid}/api_key = key
$ch = curl_init($base . '/users/' . rawurlencode($uid) . '/api_key.json');
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST => 'PUT',
    CURLOPT_POSTFIELDS => json_encode($apiKey),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
]);
$ok1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_exec($ch); $ok1 = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);

// 2) BUG #8 FIX: index into api_keys/{sha256} = uid (used by api.php create_order)
$ch = curl_init($base . '/api_keys/' . hash('sha256', $apiKey) . '.json');
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST => 'PUT',
    CURLOPT_POSTFIELDS => json_encode($uid),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
]);
curl_exec($ch); $ok2 = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);

if ($ok1 >= 200 && $ok1 < 300 && $ok2 >= 200 && $ok2 < 300) {
    echo json_encode(['ok' => true, 'api_key' => $apiKey]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'API Key generate failed', 'http' => [$ok1, $ok2]]);
}
