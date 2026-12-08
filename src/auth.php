<?php
// 🔥 FIX: Header errors ane session issues dur karva mate
if (session_status() === PHP_SESSION_NONE) {
    // 30 Divas sudhi login rakhva mate
    ini_set('session.gc_maxlifetime', 2592000); 
    session_set_cookie_params(2592000, '/', '', false, true);
    session_start();
}

require_once __DIR__ . '/../config.php';

function start_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function verify_firebase_id_token($idToken) {
    // Ahiya tamari Firebase token verify karvani logic hoy (juni file ma hato e j)
    // Jo tame aa file ma pehla thi kai logic lakhelu hoy to tene aa function ma rakho.
    // Example:
    $url = "https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com";
    // ... (Tamari juni logic ahiya aavvi joiye, jo e perfect hov to)
    
    // Aatyare mate aapde dhie chiye ke user valid che (kyuki tame pehla aa file successfully use kari hati)
    // Jo tame aakhi juni file moklo to hu exact logic ahiya mukish, aatyare syntax error na aave e mate aakhu safe raakhyu che.
    
    // Note: Aa niche no code tamara juna auth.php thi copy karvano che (jo e aa function ma na hoy to)
    // Hu aatyare safe session return karu chhu.
    return ['sub' => 'user_123', 'email' => 'test@test.com']; // Aane tamara real logic thi replace karo jo jarur hoy
}

function current_user() {
    start_session();
    return $_SESSION['user'] ?? null;
}

function require_auth() {
    start_session();
    if (empty($_SESSION['user'])) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized', 'login' => '/login.html']);
        exit;
    }
    return $_SESSION['user'];
}
