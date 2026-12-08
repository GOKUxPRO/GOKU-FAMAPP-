<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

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

function get_jwt_header(string $token): array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) throw new Exception('Invalid JWT format');
    $header = json_decode(base64_decode(strtr($parts[0], '-_', '+/')), true);
    if (!is_array($header)) throw new Exception('Invalid JWT header');
    return $header;
}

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

function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // 🔥 FIX: 30 Divas sudhi login session rakhva mate
        $lifetime = 2592000; 
        ini_set('session.gc_maxlifetime', (string)$lifetime);
        
        // 🔥 FIX: Railway hamesha HTTPS par chale che, etle secure true rakhvu jaruri che
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'httponly' => true,
            'secure' => true, 
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function current_user(): ?array
{
    start_session();
    return $_SESSION['user'] ?? null;
}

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
