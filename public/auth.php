<?php
// 🔥 બધા PHP એરર્સ છુપાવો જેથી JSON ફોર્મેટ ના બગડે
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/../src/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$data    = json_decode(file_get_contents('php://input'), true);
$idToken = $data['idToken'] ?? '';

try {
    if (empty($idToken)) {
        throw new Exception('No token provided');
    }

    $claims = verify_firebase_id_token($idToken);
    $uid     = $claims['sub'];
    $email   = $claims['email'] ?? null;
    $name    = $claims['name'] ?? null;
    $picture = $claims['picture'] ?? null;

    $user = [
        'uid'       => $uid,
        'email'     => $email,
        'name'      => $name,
        'picture'   => $picture,
        'lastLogin' => time(),
    ];

    if (defined('FIREBASE_DB_URL') && FIREBASE_DB_URL) {
        $url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '.json';
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'PATCH',
            CURLOPT_POSTFIELDS     => json_encode($user),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 10,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    start_session();
    // જો હેડર્સ પહેલેથી સેન્ડ ના થયા હોય તો જ સેશન રીજનરેટ કરો
    if (!headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['user'] = $user;

    echo json_encode(['ok' => true, 'user' => $user]);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['error' => $e->getMessage()]);
}
