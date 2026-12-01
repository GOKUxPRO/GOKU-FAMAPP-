
<?php
declare(strict_types=1);

/**
 * FamGateway - Firebase Authentication
 * Firebase ID Token verification using Google's X.509 certificates.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Fetch Google's Firebase public certificates.
 */
function get_firebase_public_keys(): array
{
    static $cachedKeys = null;

    if ($cachedKeys !== null) {
        return $cachedKeys;
    }

    $url = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    $response = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ],
        ]);

        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($response === false || $status !== 200) {
            throw new Exception(
                'Firebase public keys request failed: ' . $error
            );
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'ignore_errors' => false
            ]
        ]);

        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            throw new Exception('Unable to fetch Firebase public keys');
        }
    }

    $keys = json_decode($response, true);

    if (!is_array($keys) || empty($keys)) {
        throw new Exception('Invalid Firebase public keys response');
    }

    $cachedKeys = $keys;

    return $cachedKeys;
}

/**
 * Decode JWT header safely.
 */
function get_jwt_header(string $token): array
{
    $parts = explode('.', $token);

    if (count($parts) !== 3) {
        throw new Exception('Invalid JWT format');
    }

    $header = json_decode(
        base64_decode(
            strtr($parts[0], '-_', '+/') .
            str_repeat('=', (4 - strlen($parts[0]) % 4) % 4)
        ),
        true
    );

    if (!is_array($header)) {
        throw new Exception('Invalid JWT header');
    }

    return $header;
}

/**
 * Verify Firebase ID token.
 */
function verify_firebase_id_token(string $idToken): array
{
    $projectId = FIREBASE_PROJECT_ID;

    if (
        empty($projectId) ||
        $projectId === 'your-project-id'
    ) {
        throw new Exception('Firebase project ID is not configured');
    }

    if (empty($idToken)) {
        throw new Exception('Firebase ID token is missing');
    }

    if (strlen($idToken) > 20000) {
        throw new Exception('Firebase ID token is too large');
    }

    // Read JWT header.
    $header = get_jwt_header($idToken);

    if (($header['alg'] ?? '') !== 'RS256') {
        throw new Exception('Unsupported JWT algorithm');
    }

    $kid = $header['kid'] ?? '';

    if (!is_string($kid) || $kid === '') {
        throw new Exception('JWT key ID is missing');
    }

    // Fetch Firebase X.509 public certificates.
    $certificates = get_firebase_public_keys();

    if (!isset($certificates[$kid])) {
        throw new Exception('Firebase signing certificate not found');
    }

    $certificate = $certificates[$kid];

    if (!is_string($certificate) || empty($certificate)) {
        throw new Exception('Invalid Firebase signing certificate');
    }

    // Verify signature using the matching X.509 certificate.
    $key = new Key($certificate, 'RS256');

    $decoded = JWT::decode($idToken, $key);

    $claims = (array) $decoded;

    // Validate audience.
    if (($claims['aud'] ?? '') !== $projectId) {
        throw new Exception('Invalid Firebase token audience');
    }

    // Validate issuer.
    $expectedIssuer =
        'https://securetoken.google.com/' . $projectId;

    if (($claims['iss'] ?? '') !== $expectedIssuer) {
        throw new Exception('Invalid Firebase token issuer');
    }

    // Validate subject / UID.
    $uid = $claims['sub'] ?? '';

    if (
        !is_string($uid) ||
        $uid === '' ||
        strlen($uid) > 128
    ) {
        throw new Exception('Invalid Firebase user UID');
    }

    // Validate expiry.
    if (($claims['exp'] ?? 0) <= time()) {
        throw new Exception('Firebase token expired');
    }

    // Validate issued-at time.
    $issuedAt = $claims['iat'] ?? 0;

    if (
        !is_numeric($issuedAt) ||
        $issuedAt > time() + 60 ||
        $issuedAt <= 0
    ) {
        throw new Exception('Invalid token issued-at time');
    }

    // Validate authentication time.
    $authTime = $claims['auth_time'] ?? 0;

    if (
        !is_numeric($authTime) ||
        $authTime > time() + 60 ||
        $authTime <= 0
    ) {
        throw new Exception('Invalid authentication time');
    }

    return $claims;
}

/**
 * Start secure PHP session.
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {

        $isHttps =
            (!empty($_SERVER['HTTPS']) &&
             strtolower((string) $_SERVER['HTTPS']) !== 'off')
            ||
            (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

/**
 * Get currently authenticated user.
 */
function current_user(): ?array
{
    start_session();

    return isset($_SESSION['user']) && is_array($_SESSION['user'])
        ? $_SESSION['user']
        : null;
}

/**
 * Require authentication for protected pages and APIs.
 */
function require_auth(): array
{
    $user = current_user();

    if (!$user) {
        http_response_code(401);

        header('Content-Type: application/json');

        echo json_encode([
            'ok' => false,
            'error' => 'Unauthorized',
            'login' => '/login.html'
        ]);

        exit;
    }

    return $user;
}
