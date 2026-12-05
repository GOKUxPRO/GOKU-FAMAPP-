<?php
// Composer autoload
require __DIR__ . '/vendor/autoload.php';

// Config load
if (file_exists(__DIR__ . '/config.php')) {
    require __DIR__ . '/config.php';
}

use Kreait\Firebase\Factory;

// ─────────────────────────────────────────────────────────
// 1. Firebase Credentials
// ─────────────────────────────────────────────────────────
$serviceAccountJson = getenv('FIREBASE_CREDENTIALS');

if (!$serviceAccountJson) {
    $localFile = __DIR__ . '/firebase-credentials.json';
    if (file_exists($localFile)) {
        $serviceAccountJson = file_get_contents($localFile);
    } else {
        die(json_encode(["error" => "Firebase credentials missing. Please set FIREBASE_CREDENTIALS in Railway."]));
    }
}

$serviceAccount = json_decode($serviceAccountJson, true);

if (!$serviceAccount) {
    $fixedJson      = str_replace(["\r", "\n"], '', $serviceAccountJson);
    $serviceAccount = json_decode($fixedJson, true);
}

if (!$serviceAccount) {
    die(json_encode(["error" => "Invalid Firebase JSON format. Check Environment Variables."]));
}

// ─────────────────────────────────────────────────────────
// 2. Firebase Connection
// ─────────────────────────────────────────────────────────
try {
    $dbUrl   = defined('FIREBASE_DB_URL') ? FIREBASE_DB_URL : 'https://tamari-project-id.firebaseio.com';
    $factory = (new Factory)
        ->withServiceAccount($serviceAccount)
        ->withDatabaseUri($dbUrl);
    $database = $factory->createDatabase();
} catch (\Throwable $e) {
    die(json_encode(["error" => "Firebase Connection Failed: " . $e->getMessage()]));
}

// ─────────────────────────────────────────────────────────
// 3. Encryption Helpers
//    Format: base64(iv) : base64(cipher_raw)
//    Key   : sha256(ENCRYPTION_KEY, true)   (32 bytes)
// ─────────────────────────────────────────────────────────
function _cipher_key() {
    $keyString = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
    return hash('sha256', $keyString, true);
}

function encrypt_pass($data) {
    $cipher = "aes-256-cbc";
    $key    = _cipher_key();
    $iv     = random_bytes(openssl_cipher_iv_length($cipher));
    $enc    = openssl_encrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv) . ':' . base64_encode($enc);
}

function decrypt_pass($data) {
    if (empty($data) || !is_string($data)) {
        return false;
    }

    $cipher = "aes-256-cbc";
    $key    = _cipher_key();
    $ivLen  = openssl_cipher_iv_length($cipher);

    // ── NEW FORMAT: base64(iv):base64(cipher_raw) ─────────
    $parts = explode(':', $data, 2);
    if (count($parts) === 2) {
        $iv  = base64_decode($parts[0], true);
        $enc = base64_decode($parts[1], true);
        if ($iv !== false && $enc !== false && strlen($iv) === $ivLen) {
            $r = openssl_decrypt($enc, $cipher, $key, OPENSSL_RAW_DATA, $iv);
            if ($r !== false) {
                return $r;
            }
        }
    }

    // ── LEGACY FORMAT (from old broken connect.php) ───────
    // Outer: base64( inner_cipher_base64 :: iv_raw )
    // Old code used raw ENCRYPTION_KEY (openssl zero-pads to 32)
    $decoded = base64_decode($data, true);
    if ($decoded !== false && strpos($decoded, '::') !== false) {
        list($encB64, $ivRaw) = explode('::', $decoded, 2);
        if (strlen($ivRaw) === $ivLen) {
            $encBin = base64_decode($encB64, true);
            if ($encBin !== false) {
                $keyString = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'gokuxfam_super_secret_key_1234567890';
                // Old openssl_encrypt with raw string key = first 32 bytes (zero-padded)
                $rawKey = str_pad(substr($keyString, 0, 32), 32, "\0");
                $r = openssl_decrypt($encBin, $cipher, $rawKey, OPENSSL_RAW_DATA, $ivRaw);
                if ($r !== false) {
                    return $r;
                }
            }
        }
    }

    return false;
}
