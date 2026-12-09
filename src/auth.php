<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

function verify_firebase_id_token(string $idToken): array {
    $projectId = FIREBASE_PROJECT_ID;

    // 1. Google ના X.509 પ્રમાણપત્રો મેળવો
    $keysUrl = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    $keysJson = @file_get_contents($keysUrl);
    if (!$keysJson) {
        throw new Exception('Google public keys fetch failed');
    }
    $certs = json_decode($keysJson, true);
    if (!is_array($certs)) {
        throw new Exception('Invalid JSON received from Google');
    }

    // 2. JWT હેડરમાંથી `kid` (Key ID) કાઢો
    $tokenParts = explode('.', $idToken);
    if (count($tokenParts) !== 3) {
        throw new Exception('Invalid JWT structure');
    }
    $header = json_decode(base64_decode(strtr($tokenParts[0], '-_', '+/')), true);
    if (empty($header['kid'])) {
        throw new Exception('JWT header does not contain a valid kid');
    }

    // 3. `kid` ને અનુરૂપ પ્રમાણપત્ર શોધો
    $kid = $header['kid'];
    if (!isset($certs[$kid])) {
        throw new Exception('No matching public key found for the token');
    }
    $certificate = $certs[$kid];

    // 4. X.509 પ્રમાણપત્રમાંથી પબ્લિક કી કાઢો
    $publicKey = openssl_pkey_get_public($certificate);
    if (!$publicKey) {
        throw new Exception('Failed to parse public key from X.509 certificate');
    }

    // 5. ટોકન ડીકોડ અને વેરિફાય કરો
    $decoded = (array) JWT::decode($idToken, new Key($publicKey, 'RS256'));

    // 6. ટોકનની માન્યતા ચકાસો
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
