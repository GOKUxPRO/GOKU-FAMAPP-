<?php
declare(strict_types=1);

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
    if ($cachedKeys !== null) return $cachedKeys;
    
    $url = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response === false) throw new Exception('Unable to fetch Firebase keys');
    $keys = json_decode($response, true);
    if (!is_array($keys)) throw new Exception('Invalid Firebase keys');
    
    $cachedKeys = $keys;
    return $cachedKeys;
}

/**
 * Decode JWT header safely with proper base64 padding.
 */
function get_jwt_header(string $token): array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) throw new Exception('Invalid JWT format');
    
    $headerB64 = $parts[0];
    // 🔥 FIX: Add proper base64 padding
    $headerB64 .= str_repeat('=', (4 - strlen($headerB64) % 4) % 4); 
    
    $header = json_decode(base64_decode(strtr($headerB64, '-_', '+/')), true);
    
    if (!is_array($header)) throw new Exception('Invalid JWT header');
    return $header;
}

/**
 * Verify Firebase ID token.
 */
function verify_firebase_id_token(string $idToken): array
{
    $projectId = FIREBASE_PROJECT_ID;
    if (empty($projectId)) throw new Exception('Project ID not configured');
    
    $header = get_jwt_header($idToken);
    if (($header['alg'] ?? '') !== 'RS256') throw new Exception('Unsupported algorithm');
    
    $kid = $header['kid'] ?? '';
    $certificates = get_firebase_public_keys();
    if (!isset($certificates[$kid])) throw new Exception('Certificate not found');
    
    $key = new Key($certificates[$kid], 'RS256');
    $decoded = JWT::decode($idToken, $key);
    $claims = (array) $decoded;

    if (($claims['aud'] ?? '') !== $projectId) throw new Exception('Invalid audience');
    if (($claims['iss'] ?? '') !== 'https://securetoken.google.com/' . $projectId) throw new Exception('Invalid issuer');
    if (($claims['exp'] ?? 0) <= time()) throw new Exception('Token expired');

    return $claims;
}

/**
 * Helper to determine if HTTPS is enabled (handles Railway proxy headers).
 */
function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') 
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/**
 * Create signed long-lived cookie (30 days).
 */
function create_auth_cookie(array $user): void {
    $secret = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
    $expiry = time() + (30 * 24 * 60 * 60); // 30 days
    
    $payload = [
        'uid'     => $user['uid'],
        'email'   => $user['email'] ?? null,
        'name'    => $user['name'] ?? null,
        'picture' => $user['picture'] ?? null,
        'exp'     => $expiry
    ];
    
    $json = json_encode($payload);
    $b64_payload = base64_encode($json);
    $signature = hash_hmac('sha256', $b64_payload, $secret);
    $cookie_value = $b64_payload . '.' . $signature;
    
    setcookie('fam_auth', $cookie_value, [
        'expires' => $expiry,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

/**
 * Verify and restore user from cookie.
 */
function verify_auth_cookie(): ?array {
    if (empty($_COOKIE['fam_auth'])) return null;
    
    $parts = explode('.', $_COOKIE['fam_auth']);
    if (count($parts) !== 2) return null;
    
    list($b64_payload, $signature) = $parts;
    $secret = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
    $expected_signature = hash_hmac('sha256', $b64_payload, $secret);
    
    // Verify signature securely
    if (!hash_equals($expected_signature, $signature)) return null;
    
    $json = base64_decode($b64_payload);
    if ($json === false) return null;
    
    $payload = json_decode($json, true);
    if (!$payload || !isset($payload['exp']) || $payload['exp'] < time()) return null;
    
    return [
        'uid'       => $payload['uid'],
        'email'     => $payload['email'] ?? null,
        'name'      => $payload['name'] ?? null,
        'picture'   => $payload['picture'] ?? null,
        'lastLogin' => time()
    ];
}

/**
 * Clear auth cookie on logout.
 */
function clear_auth_cookie(): void {
    setcookie('fam_auth', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

/**
 * Start secure PHP session and restore from cookie if needed.
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $lifetime = 2592000; // 30 days
        ini_set('session.gc_maxlifetime', (string)$lifetime);
        
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'httponly' => true,
            'secure' => is_https(),
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // 🔥 FIX: Restore session from persistent cookie if server restarted
    if (empty($_SESSION['user'])) {
        $restored_user = verify_auth_cookie();
        if ($restored_user) {
            $_SESSION['user'] = $restored_user;
            // Refresh the cookie to slide the expiration
            create_auth_cookie($restored_user); 
        }
    }
}

/**
 * Get currently authenticated user.
 */
function current_user(): ?array
{
    start_session();
    return $_SESSION['user'] ?? null;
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
        echo json_encode(['ok' => false, 'error' => 'Unauthorized', 'login' => '/']);
        exit;
    }
    return $user;
}
