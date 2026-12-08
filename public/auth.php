<?php
require_once __DIR__ . '/../src/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$data    = json_decode(file_get_contents('php://input'), true);
$idToken = $data['idToken'] ?? '';

try {
    $claims = verify_firebase_id_token($idToken);

    $user = [
        'uid'       => $claims['sub'],
        'email'     => $claims['email'] ?? null,
        'name'      => $claims['name'] ?? null,
        'picture'   => $claims['picture'] ?? null,
        'lastLogin' => time(),
    ];

    // Save user data to Firebase
    if (defined('FIREBASE_DB_URL')) {
        $url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($claims['sub']) . '.json';
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'PATCH',
            CURLOPT_POSTFIELDS     => json_encode($user),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    // Start standard PHP session
    start_session();
    session_regenerate_id(true); 
    $_SESSION['user'] = $user;

    // 🔥 FIX: Create the long-lived HMAC cookie so login survives redeploys
    create_auth_cookie($user);

    echo json_encode(['ok' => true, 'user' => $user]);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
