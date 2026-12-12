<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, X-API-Key");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../src/webhook.php';

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?: [];

function tg_send($botToken, $chatId, $htmlMessage) {
    if (!$botToken || !$chatId) return;
    $ch = curl_init("https://api.telegram.org/bot{$botToken}/sendMessage");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'chat_id' => $chatId, 'text' => $htmlMessage,
            'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    @curl_exec($ch);
    curl_close($ch);
}
function tg_esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }

// ─── Rate limit (transaction-safe + X-Forwarded-For aware) ──
$ipRaw = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$ip    = trim(explode(',', $ipRaw)[0]);
$rateLimitRef = 'rate_limits/' . md5($ip) . '/' . floor(time() / 60);

try {
    $txn = $database->getReference($rateLimitRef)->transaction(function ($cur) {
        return ((int)($cur ?? 0)) + 1;
    });
    $newCount = (int)($txn->getValue() ?? 0);
} catch (\Throwable $e) {
    $newCount = 0;
}
if ($newCount > API_RATE_LIMIT_PER_MINUTE) {
    http_response_code(429);
    echo json_encode(["error" => "Too many requests."]);
    exit;
}

// ─── 1. REGISTER ────────────────────────────────────────
if ($action === 'register') {
    $email        = strtolower(trim($input['email'] ?? ''));
    $appPassword  = preg_replace('/\s+/', '', $input['app_password'] ?? '');
    $upiId        = trim($input['upi_id'] ?? '');
    $merchantName = trim($input['merchant_name'] ?? 'GOKUxFAMAAP');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($appPassword) !== 16 || empty($upiId)) {
        echo json_encode(["error" => "Valid email, UPI ID, and 16-char App Password required."]);
        exit;
    }

    $inbox = @imap_open("{imap.gmail.com:993/imap/ssl}INBOX", $email, $appPassword, 0, 1, ['DISABLE_AUTHENTICATOR' => 'GSSAPI']);
    if (!$inbox) {
        echo json_encode(["error" => "Gmail connection failed: " . imap_last_error()]);
        exit;
    }
    imap_close($inbox);

    $users = $database->getReference('users')->orderByChild('email')->equalTo($email)->getValue();

    if ($users) {
        $userId = array_key_first($users);
        $user   = $users[$userId];
        $rawApiKey = $user['api_key'] ?? ('pay_' . bin2hex(random_bytes(24)));
        $database->getReference('users/' . $userId)->update([
            'app_password'  => encrypt_pass($appPassword),
            'api_key'       => $rawApiKey,
            'upi_id'        => $upiId,
            'merchant_name' => $merchantName,
            'status'        => 'active',
        ]);
        $database->getReference('api_keys/' . hash('sha256', $rawApiKey))->set($userId);
        echo json_encode(["success" => true, "api_key" => $rawApiKey, "message" => "Already registered."]);
        exit;
    }

    $rawApiKey = 'pay_' . bin2hex(random_bytes(24));
    $newUserRef = $database->getReference('users')->push([
        'email'         => $email,
        'app_password'  => encrypt_pass($appPassword),
        'upi_id'        => $upiId,
        'merchant_name' => $merchantName,
        'api_key'       => $rawApiKey,
        'status'        => 'active',
        'created_at'    => time(),
    ]);
    $database->getReference('api_keys/' . hash('sha256', $rawApiKey))->set($newUserRef->getKey());
    echo json_encode(["success" => true, "api_key" => $rawApiKey]);
    exit;
}

// ─── 2. GET PAYMENTS ────────────────────────────────────
if ($action === 'get_payments') {
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);
    $apiKey  = $headers['x-api-key'] ?? $_GET['api_key'] ?? '';
    if (!$apiKey) { echo json_encode(["error" => "API Key missing."]); exit; }

    $userId = $database->getReference('api_keys/' . hash('sha256', $apiKey))->getValue();
    if (!$userId) { echo json_encode(["error" => "Invalid API Key."]); exit; }

    $payments = $database->getReference('payments/' . $userId)->getValue() ?: [];
    $payments = array_values($payments);
    usort($payments, fn($a, $b) => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));

    $result = [];
    foreach (array_slice($payments, 0, 50) as $p) {
        $result[] = [
            "amount"         => $p['amount']         ?? 0,
            "utr"            => $p['utr']            ?? '-',
            "transaction_id" => $p['transaction_id'] ?? '-',
            "sender_name"    => $p['sender_name']    ?? '-',
            "received_at"    => date('d M, H:i', $p['created_at'] ?? time()),
        ];
    }
    echo json_encode(["success" => true, "data" => $result]);
    exit;
}

// ─── 3. CREATE ORDER (secure ID + rotation fallback) ────
if ($action === 'create_order') {
    $amount = floatval($input['amount'] ?? 0);
    $apiKey = $input['api_key'] ?? '';

    if ($amount <= 0 || !$apiKey) {
        echo json_encode(["error" => "Amount and API Key required."]); exit;
    }

    $userId = $database->getReference('api_keys/' . hash('sha256', $apiKey))->getValue();
    if (!$userId) { echo json_encode(["error" => "Invalid API Key."]); exit; }

    $userData = $database->getReference('users/' . $userId)->getValue();
    if (!$userData) { echo json_encode(["error" => "User data not found."]); exit; }

    $accounts = $userData['accounts'] ?? [];
    $settings = $userData['settings'] ?? [];

    $userUpiId    = $userData['upi_id']        ?? ($settings['upi_id']        ?? '');
    $merchantName = $userData['merchant_name'] ?? ($settings['merchant_name'] ?? 'GOKUxFAMAAP');
    $accountId    = 'default';

    if (!empty($accounts)) {
        $bestAccount    = null;
        $lowestPriority = 999;

        foreach ($accounts as $accId => $acc) {
            if (empty($acc['upi'])) continue;
            $count    = (int)($acc['payment_count'] ?? 0);
            $priority = (int)($acc['priority']      ?? 99);

            if ($count < 8 && $priority < $lowestPriority) {
                $lowestPriority = $priority;
                $acc['id'] = $accId;
                $bestAccount = $acc;
            }
        }

        // 🔥 Rotation fallback — all accounts full, pick lowest count
        if (!$bestAccount) {
            $minCount = PHP_INT_MAX;
            foreach ($accounts as $accId => $acc) {
                if (empty($acc['upi'])) continue;
                $count = (int)($acc['payment_count'] ?? 0);
                if ($count < $minCount) {
                    $minCount = $count;
                    $acc['id'] = $accId;
                    $bestAccount = $acc;
                }
            }
        }

        if ($bestAccount) {
            $userUpiId    = $bestAccount['upi'];
            $merchantName = $bestAccount['merchant'] ?? 'GOKUxFAMAAP';
            $accountId    = $bestAccount['id'];
        }
    }

    if (empty($userUpiId)) {
        echo json_encode(["error" => "User UPI ID not found. Please update in dashboard."]); exit;
    }

    // 🔥 Secure Order ID (12 hex = ~280 trillion combos)
    $orderId = 'ORD' . strtoupper(bin2hex(random_bytes(6)));

    $database->getReference('orders/' . $orderId)->set([
        'user_id'       => $userId,
        'account_id'    => $accountId,
        'upi_id'        => $userUpiId,
        'merchant_name' => $merchantName,
        'amount'        => $amount,
        'status'        => 'pending',
        'created_at'    => time(),
    ]);

    // Telegram (curl, HTML, escaped)
    $chatId   = $userData['telegram_chat_id']  ?? '';
    $botToken = $userData['telegram_bot_token'] ?? '';
    if ($chatId && $botToken) {
        $scheme      = (!empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
        $host        = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $checkoutUrl = "{$scheme}://{$host}/checkout.php?order_id=" . urlencode($orderId);

        $msg = "🛒 <b>New Order Generated!</b>\n\n"
             . "💰 Amount: ₹" . tg_esc($amount) . "\n"
             . "🆔 Order ID: <code>" . tg_esc($orderId) . "</code>\n"
             . "🏦 UPI ID: <code>" . tg_esc($userUpiId) . "</code>\n\n"
             . "🔗 <a href=\"" . tg_esc($checkoutUrl) . "\">Click Here to Pay</a>";

        tg_send($botToken, $chatId, $msg);
    }

    echo json_encode([
        "success"    => true,
        "order_id"   => $orderId,
        "upi_id"     => $userUpiId,
        "payee_name" => $merchantName,
    ]);
    exit;
}

// ─── 4. VERIFY ORDER (fires webhook too) ────────────────
if ($action === 'verify_order') {
    $orderId = $input['order_id'] ?? '';
    $utr     = trim($input['utr'] ?? '');

    if (!$orderId || !$utr) {
        echo json_encode(["error" => "Order ID and UTR required."]); exit;
    }

    $order = $database->getReference('orders/' . $orderId)->getValue();
    if (!$order) { echo json_encode(["error" => "Invalid Order ID."]); exit; }

    $status    = $order['status']    ?? 'pending';
    $createdAt = $order['created_at'] ?? time();

    if ($status === 'expired' || ($status === 'pending' && (time() - $createdAt) > 600)) {
        if ($status === 'pending') {
            $database->getReference('orders/' . $orderId . '/status')->set('expired');
        }
        echo json_encode(["success" => false, "error" => "Payment link has expired. Please create a new order."]);
        exit;
    }

    if (in_array($status, ['paid', 'completed'], true)) {
        echo json_encode(["success" => true, "message" => "Payment already verified."]);
        exit;
    }

    $utrLockRef   = 'utr_locks/' . md5($utr);
    $existingLock = $database->getReference($utrLockRef)->getValue();
    if ($existingLock && $existingLock !== $orderId) {
        echo json_encode(["success" => false, "error" => "This UTR was already used for another order."]);
        exit;
    }

    $userId   = $order['user_id'] ?? '';
    $orderUpi = trim($order['upi_id'] ?? '');
    $payments = $database->getReference('payments/' . $userId)->getValue() ?: [];

    $found         = false;
    $matchedAmount = 0;
    $matchedTxnId  = '';
    $inputUtr      = strtoupper($utr);

    foreach ($payments as $p) {
        $dbUtr      = strtoupper((string)($p['utr']            ?? ''));
        $dbTxn      = strtoupper((string)($p['transaction_id'] ?? ''));
        $receivedIn = trim($p['received_in'] ?? '');

        $matchUtr = ($dbUtr !== '' && (strpos($dbUtr, $inputUtr) !== false || strpos($inputUtr, $dbUtr) !== false));
        $matchTxn = ($dbTxn !== '' && (strpos($dbTxn, $inputUtr) !== false || strpos($inputUtr, $dbTxn) !== false));

        if (($matchUtr || $matchTxn) && (empty($receivedIn) || $receivedIn === $orderUpi)) {
            $found         = true;
            $matchedAmount = (float)($p['amount'] ?? 0);
            $matchedTxnId  = $dbTxn ?: $dbUtr ?: $utr;
            break;
        }
    }

    if (!$found) {
        echo json_encode(["success" => false, "error" => "UTR not found for this specific UPI ID."]);
        exit;
    }

    if (abs($matchedAmount - (float)$order['amount']) > 0.1) {
        echo json_encode(["success" => false, "error" => "Amount mismatch."]);
        exit;
    }

    $database->getReference($utrLockRef)->set($orderId);
    $database->getReference('orders/' . $orderId)->update([
        'status'       => 'paid',
        'is_completed' => true,
        'utr'          => $utr,
        'completed_at' => time(),
    ]);

    // 🔥 FIRE WEBHOOK
    try {
        fire_payment_webhook($database, $userId, $orderId, $order, $utr, 'manual');
    } catch (\Throwable $e) { /* silent */ }

    echo json_encode(["success" => true, "message" => "Payment verified successfully!"]);
    exit;
}

// ─── 5. DELETE ACCOUNT ──────────────────────────────────
if ($action === 'delete_account') {
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);
    $apiKey  = $headers['x-api-key'] ?? $_GET['api_key'] ?? '';
    if (!$apiKey) { echo json_encode(["error" => "API Key missing."]); exit; }

    $hashedApiKey = hash('sha256', $apiKey);
    $userId       = $database->getReference('api_keys/' . $hashedApiKey)->getValue();
    if (!$userId) { echo json_encode(["error" => "Invalid API Key."]); exit; }

    $database->getReference('api_keys/' . $hashedApiKey)->remove();
    $database->getReference('users/'    . $userId)->remove();
    $database->getReference('payments/' . $userId)->remove();

    // Only fetch user's orders (scoped query)
    try {
        $orders = $database->getReference('orders')->orderByChild('user_id')->equalTo($userId)->getValue() ?: [];
    } catch (\Throwable $e) {
        $orders = $database->getReference('orders')->getValue() ?: [];
        $orders = array_filter($orders, fn($o) => ($o['user_id'] ?? '') === $userId);
    }
    foreach ($orders as $oid => $o) {
        $database->getReference('orders/' . $oid)->remove();
    }

    echo json_encode(["success" => true, "message" => "Account deleted successfully."]);
    exit;
}

echo json_encode(["error" => "Unknown action."]);
