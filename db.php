<?php
require __DIR__ . '/vendor/autoload.php';
if (file_exists(__DIR__ . '/config.php')) require __DIR__ . '/config.php';

use Kreait\Firebase\Factory;

$serviceAccountJson = getenv('FIREBASE_CREDENTIALS');
if (!$serviceAccountJson) {
    $localFile = __DIR__ . '/firebase-credentials.json';
    if (file_exists($localFile)) $serviceAccountJson = file_get_contents($localFile);
    else die(json_encode(["error" => "Firebase credentials missing. Set FIREBASE_CREDENTIALS."]));
}
$serviceAccount = json_decode($serviceAccountJson, true);
if (!$serviceAccount) {
    $serviceAccount = json_decode(str_replace(["\r","\n"], '', $serviceAccountJson), true);
}
if (!$serviceAccount) die(json_encode(["error" => "Invalid Firebase JSON."]));

try {
    $dbUrl = defined('FIREBASE_DB_URL') ? FIREBASE_DB_URL : 'https://tamari-project-id.firebaseio.com';
    $factory = (new Factory)->withServiceAccount($serviceAccount)->withDatabaseUri($dbUrl);
    $database = $factory->createDatabase();
} catch (\Throwable $e) {
    die(json_encode(["error" => "Firebase Connection Failed: " . $e->getMessage()]));
}

function _cipher_key() {
    $keyString = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
    return hash('sha256', $keyString, true);
}

function encrypt_pass($data) {
    $cipher = "aes-256-cbc";
    $key = _cipher_key();
    $iv = random_bytes(openssl_cipher_iv_length($cipher));
    $enc = openssl_encrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv) . ':' . base64_encode($enc);
}

function decrypt_pass($data) {
    if (empty($data) || !is_string($data)) return false;
    $cipher = "aes-256-cbc";
    $key = _cipher_key();
    $ivLen = openssl_cipher_iv_length($cipher);

    // NEW format: base64(iv):base64(enc_raw)  — used by encrypt_pass()
    $parts = explode(':', $data, 2);
    if (count($parts) === 2) {
        $iv  = base64_decode($parts[0], true);
        $enc = base64_decode($parts[1], true);
        if ($iv !== false && $enc !== false && strlen($iv) === $ivLen) {
            $r = openssl_decrypt($enc, $cipher, $key, OPENSSL_RAW_DATA, $iv);
            if ($r !== false) return $r;
        }
    }

    // LEGACY format from broken connect.php: base64( base64(enc) :: iv_raw )
    $decoded = base64_decode($data, true);
    if ($decoded !== false && strpos($decoded, '::') !== false) {
        list($encB64, $ivRaw) = explode('::', $decoded, 2);
        if (strlen($ivRaw) === $ivLen) {
            $encBin = base64_decode($encB64, true);
            if ($encBin !== false) {
                // Legacy used RAW key string (openssl pads/truncates to 32 bytes)
                $keyString = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
                $rawKey = substr($keyString . str_repeat("\0", 32), 0, 32);
                $r = openssl_decrypt($encBin, $cipher, $rawKey, OPENSSL_RAW_DATA, $ivRaw);
                if ($r !== false) return $r;
            }
        }
    }
    return false;
}
