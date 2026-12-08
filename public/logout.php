<?php
require_once __DIR__ . '/../src/auth.php';

// Start session to access it
start_session();

// Clear all session data
$_SESSION = [];
session_destroy();

// 🔥 FIX: Clear the HMAC cookie
clear_auth_cookie();

header('Content-Type: application/json');
echo json_encode(['ok' => true]);
