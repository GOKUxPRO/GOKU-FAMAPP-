<?php
require_once __DIR__ . '/../src/auth.php';

start_session();

// 1. સેશન ખાલી કરો
$_SESSION = [];
session_destroy();

// 2. 🔥 કૂકી પણ ડિલીટ કરો (એક્સપાયરી પાછળની તારીખ સેટ કરીને)
if (isset($_COOKIE['fam_auth'])) {
    setcookie('fam_auth', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

header('Content-Type: application/json');
echo json_encode(['ok' => true]);
