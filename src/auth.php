<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;   // 🔥 આ લાઇન ખૂટતી હતી, જેના કારણે "Class Key not found" એરર આવતી હતી
use Firebase\JWT\JWK;

// JWT હેડર મેળવવા માટેનું ફંક્શન (base64 padding ફિક્સ સાથે)
function get_jwt_header(string $token): array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) throw new Exception('Invalid JWT format');
    
    $headerB64 = $parts[0];
    $headerB64 .= str_repeat('=', (4 - strlen($headerB64) % 4) % 4); 
    $header = json_decode(base64_decode(strtr($headerB64, '-_', '+/')), true);
    
    if (!is_array($header)) throw new Exception('Invalid JWT header');
    return $header;
}

/**
 * Firebase ID Token વેરિફાય કરવા માટે
 */
function verify_firebase_id_token(string $idToken): array {
    $projectId = FIREBASE_PROJECT_ID;

    $keysUrl = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    $keysJson = @file_get_contents($keysUrl);
    if (!$keysJson) throw new Exception('Google public keys fetch failed');
    
    $certs = json_decode($keysJson, true);
    if (!is_array($certs)) throw new Exception('Invalid JSON received from Google');

    $header = get_jwt_header($idToken);
    if (empty($header['kid'])) throw new Exception('JWT header does not contain a valid kid');

    $kid = $header['kid'];
    if (!isset($certs[$kid])) throw new Exception('No matching public key found for the token');
    
    $certificate = $certs[$kid];
    $publicKey = openssl_pkey_get_public($certificate);
    if (!$publicKey) throw new Exception('Failed to parse public key from X.509 certificate');

    $decoded = (array) JWT::decode($idToken, new Key($publicKey, 'RS256'));

    if (($decoded['aud'] ?? '') !== $projectId) throw new Exception('Invalid audience');
    if (($decoded['iss'] ?? '') !== "https://securetoken.google.com/$projectId") throw new Exception('Invalid issuer');
    if (($decoded['exp'] ?? 0) < time()) throw new Exception('Token expired');
    if (empty($decoded['sub'])) throw new Exception('Invalid subject');

    return $decoded;
}

/**
 * 🔥 HMAC કૂકી બનાવવા માટે (લોગિન વખતે વપરાશે)
 */
function create_auth_cookie(array $user): void {
    $secret = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
    $expiry = time() + (30 * 24 * 60 * 60); // 30 દિવસ
    
    $payload = json_encode([
        'user' => $user,
        'exp'  => $expiry
    ]);
    
    $encodedPayload = base64_encode($payload);
    $signature = hash_hmac('sha256', $encodedPayload, $secret);
    $cookieValue = $encodedPayload . '.' . $signature;

    setcookie('fam_auth', $cookieValue, [
        'expires'  => $expiry,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

/**
 * સેશન શરૂ કરવા માટે (કૂકીમાંથી યુઝર રીકવર કરવા સાથે)
 */
function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            session_set_cookie_params([
                'httponly' => true,
                'secure'   => !empty($_SERVER['HTTPS']) || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'),
                'samesite' => 'Lax',
            ]);
        }
        session_start();
    }

    // 🔥 જો સેશન ખાલી હોય (કન્ટેનર રીસ્ટાર્ટ થયું હોય) તો કૂકી ચેક કરો
    if (empty($_SESSION['user']) && isset($_COOKIE['fam_auth'])) {
        $secret = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
        $parts = explode('.', $_COOKIE['fam_auth']);
        
        if (count($parts) === 2) {
            list($encodedPayload, $signature) = $parts;
            $expectedSignature = hash_hmac('sha256', $encodedPayload, $secret);
            
            // સિگ્નેચર મેચ થાય છે કે નહીં તે ચેક કરો
            if (hash_equals($expectedSignature, $signature)) {
                $payload = json_decode(base64_decode($encodedPayload), true);
                
                // એક્સપાયરી ચેક કરો
                if (isset($payload['exp']) && $payload['exp'] > time() && isset($payload['user'])) {
                    $_SESSION['user'] = $payload['user']; // સેશન રીસ્ટોર કરો
                }
            }
        }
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
