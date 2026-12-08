<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, X-API-Key");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require __DIR__ . '/../db.php';

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?: [];

// Test Action (Browser ma check karva mate)
if ($action === 'test') {
    echo json_encode(["status" => "success", "message" => "API is working perfectly!"]);
    exit;
}

// Rate Limiting
$ip           = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateLimitRef = 'rate_limits/' . md5($ip) . '/' . floor(time() / 60);
$requestCount = (int)($database->getReference($rateLimitRef)->getValue() ?: 0);

if ($requestCount >= API_RATE_LIMIT_PER_MINUTE) {
    http_response_code(429);
    echo json_encode(["error" => "Too many requests."]);
    exit;
}
$database->getReference($rateLimitRef)->set($requestCount + 1);

// 3. CREATE ORDER
if ($action === 'create_order') {
    $amount = floatval($input['amount'] ?? 0);
    $apiKey = $input['api_key'] ?? '';

    if ($amount <= 0 || !$apiKey) {
        echo json_encode(["error" => "Amount and API Key required."]);
        exit;
    }

    $userId = $database->getReference('api_keys/' . hash('sha256', $apiKey))->getValue();
    if (!$userId) { echo json_encode(["error" => "Invalid API Key."]); exit; }

    $userData = $database->getReference('users/' . $userId)->getValue();
    
    $userUpiId     = $userData['upi_id'] ?? ($userData['settings']['upi_id'] ?? '');
    $merchantName  = $userData['merchant_name'] ?? ($userData['settings']['merchant_name'] ?? 'GOKUxFAMAAP');

    if (empty($userUpiId)) {
        echo json_encode(["error" => "User UPI ID not found. Please update in dashboard."]);
        exit;
    }

    $orderId = 'ORD' . strtoupper(substr(uniqid(), -6));

    $database->getReference('orders/' . $orderId)->set([
        'user_id'       => $userId,
        'upi_id'        => $userUpiId,
        'merchant_name' => $merchantName, 
        'amount'        => $amount,
        'status'        => 'pending',
        'created_at'    => time(),
    ]);

    echo json_encode([
        "success"    => true,
        "order_id"   => $orderId,
        "upi_id"     => $userUpiId,
        "payee_name" => $merchantName,
    ]);
    exit;
}

// (Jo tamne bija actions ni jarur hoy to ahiya add kari shako, jem ke register, verify_order)
// ...

echo json_encode(["error" => "Unknown action."]);
