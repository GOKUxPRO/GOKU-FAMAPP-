<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\JWK;

/**
 * Firebase ID token verify કરે છે. ફેક થાય તો Exception ફેંકે.
 */
function verify_firebase_id_token(string $idToken): array {
    $projectId = FIREBASE_PROJECT_ID;

    // Google ના public keys એક વાર fetch કરો (1 કલાક કેશ કરી શકાય)
    $keysUrl  = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    $keysJson = @file_get_contents($keysUrl);
    if (!$keysJson) {
        throw new Exception('Google public keys fetch failed');
    }
    $keys = JWK::parseKeySet(json_decode($keysJson, true));

    $decoded = (array) JWT::decode($idToken, $keys);

    // Google જે ચેક કરવાનું કહે છે તે બધું
    if (($decoded['aud'] ?? '') !== $projectId) {
        throw new Exception('Invalid audience');
    }
    if (($decoded['iss'] ?? '') !== "https://securetoken.google.com/$projectId") {
        throw new Exception('Invalid issuer');
    }
    if (($decoded['exp'] ?? 0) < time()) {
        throw new Exception('Token expired');
    }
    if (empty($decoded['sub'])) {
        throw new Exception('Invalid subject');
    }

    return $decoded;
}

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'secure'   => !empty($_SERVER['HTTPS']),
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function current_user(): ?array {
    start_session();
    return $_SESSION['user'] ?? null;
}

/**
 * API endpoint / page પર લગાડો. Unauthenticated હોય તો 401 JSON પરત કરે.
 */
function require_auth(): array {
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized', 'login' => '/login.html']);
        exit;
    }
    return $user;
}
