<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\JWK;

function verify_firebase_id_token(string $idToken): array {
    $projectId = FIREBASE_PROJECT_ID;

    // Google ના પબ્લિક કીસ ફેચ કરો (JWK ફોર્મેટમાં)
    $keysUrl  = 'https://www.googleapis.com/service_accounts/v1/jwk/securetoken@system.gserviceaccount.com';
    $keysJson = @file_get_contents($keysUrl);
    if (!$keysJson) {
        throw new Exception('Google public keys fetch failed');
    }
    
    $keys = JWK::parseKeySet(json_decode($keysJson, true));

    // ટોકન ડીકોડ કરો
    $decoded = (array) JWT::decode($idToken, $keys);

    // સિક્યોરિટી ચેક્સ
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
        if (!headers_sent()) {
            session_set_cookie_params([
                'httponly' => true,
                'secure'   => !empty($_SERVER['HTTPS']),
                'samesite' => 'Lax',
            ]);
        }
        session_start();
    }
}

function current_user(): ?array {
    start_session();
    return $_SESSION['user'] ?? null;
}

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
