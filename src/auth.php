<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

function verify_firebase_id_token(string $idToken): array {
    $projectId = FIREBASE_PROJECT_ID;

    $keysUrl = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    $keysJson = @file_get_contents($keysUrl);
    if (!$keysJson) {
        throw new Exception('Google public keys fetch failed');
    }
    $certs = json_decode($keysJson, true);
    if (!is_array($certs)) {
        throw new Exception('Invalid JSON received from Google');
    }

    $tokenParts = explode('.', $idToken);
    if (count($tokenParts) !== 3) {
        throw new Exception('Invalid JWT structure');
    }
    $header = json_decode(base64_decode(strtr($tokenParts[0], '-_', '+/')), true);
    if (empty($header['kid'])) {
        throw new Exception('JWT header does not contain a valid kid');
    }

    $kid = $header['kid'];
    if (!isset($certs[$kid])) {
        throw new Exception('No matching public key found for the token');
    }
    $certificate = $certs[$kid];

    $publicKey = openssl_pkey_get_public($certificate);
    if (!$publicKey) {
        throw new Exception('Failed to parse public key from X.509 certificate');
    }

    $decoded = (array) JWT::decode($idToken, new Key($publicKey, 'RS256'));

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
