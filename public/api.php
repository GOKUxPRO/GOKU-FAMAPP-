<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, X-API-Key");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../src/webhook.php';

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?: [];

// Test Action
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

// ─────────────────────────────────────────────────────────
// CREATE ORDER
// ─────────────────────────────────────────────────────────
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

    $userUpiId    = $userData['upi_id']       ?? ($userData['settings']['upi_id']       ?? '');
    $merchantName = $userData['merchant_name'] ?? ($userData['settings']['merchant_name'] ?? 'GOKUxFAMAAP');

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

// ─────────────────────────────────────────────────────────
// VERIFY ORDER (manual UTR entry from checkout page)
// ─────────────────────────────────────────────────────────
if ($action === 'verify_order') {
    $orderId = trim($input['order_id'] ?? '');
    $utr     = strtoupper(trim($input['utr'] ?? ''));

    if (!$orderId || !$utr) {
        echo json_encode(["error" => "Order ID and UTR required."]);
        exit;
    }
    if (!preg_match('/^[A-Z0-9_]{6,30}$/', $utr)) {
        echo json_encode(["error" => "Invalid UTR format."]);
        exit;
    }

    $order = $database->getReference('orders/' . $orderId)->getValue();
    if (!is_array($order)) {
        echo json_encode(["error" => "Order not found."]);
        exit;
    }
    if (($order['status'] ?? '') !== 'pending') {
        echo json_encode(["error" => "Order is " . ($order['status'] ?? 'unknown') . "."]);
        exit;
    }
    if ((time() - (int)($order['created_at'] ?? 0)) > 900) {
        $database->getReference('orders/' . $orderId . '/status')->set('expired');
        echo json_encode(["error" => "Order expired."]);
        exit;
    }
    if ($database->getReference('used_utrs/' . $utr)->getValue()) {
        echo json_encode(["error" => "This UTR is already used."]);
        exit;
    }

    $database->getReference('orders/' . $orderId)->update([
        'status'       => 'paid',
        'utr'          => $utr,
        'completed_at' => time(),
        'verified_via' => 'manual',
    ]);
    $database->getReference('used_utrs/' . $utr)->set([
        'order_id' => $orderId,
        'at'       => time(),
    ]);

    // 🔥 FIRE WEBHOOK
    try {
        fire_payment_webhook($database, $order['user_id'] ?? '', $orderId, $order, $utr, 'manual');
    } catch (\Throwable $e) { }

    echo json_encode(["success" => true, "order_id" => $orderId, "utr" => $utr]);
    exit;
}

echo json_encode(["error" => "Unknown action."]);
