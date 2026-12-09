<?php
// 🔥 FIX 1: require_once વાપર્યું છે જેથી ભૂલથી પણ બે વાર લોડ ના થાય
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\JWK;

/**
 * Firebase ID token વેરિફાય કરવા માટેનું ફંક્શન
 */
function verify_firebase_id_token(string $idToken): array {
    $projectId = FIREBASE_PROJECT_ID;

    // Google ના પબ્લિક કીસ ફેચ કરો
    $keysUrl  = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    $keysJson = @file_get_contents($keysUrl);
    if (!$keysJson) {
        throw new Exception('Google public keys fetch failed');
    }
    $keys = JWK::parseKeySet(json_decode($keysJson, true));

    // ટોકન ડીકોડ કરો
    $decoded = (array) JWT::decode($idToken, $keys);

    // સિક્યોરિટી ચેક્સ (Audience, Issuer, Expiry)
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

/**
 * સેશન શરૂ કરવા માટે (Headers Sent Warning ફિક્સ સાથે)
 */
function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        // 🔥 FIX 2: જો હેડર્સ પહેલેથી મોકલાઈ ગયા ના હોય તો જ કૂકી પેરામીટર સેટ કરો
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

/**
 * હાલનો લોગિન થયેલો યુઝર મેળવવા માટે
 */
function current_user(): ?array {
    start_session();
    return $_SESSION['user'] ?? null;
}

/**
 * API કે પેજને પ્રોટેક્ટ કરવા માટે (જો લોગિન ના હોય તો 401 એરર આપશે)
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
// 🔥 ધ્યાન રાખો: અંતે ?> મૂકવાની જરૂર નથી.
