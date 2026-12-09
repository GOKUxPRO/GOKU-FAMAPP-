<?php
// ─────────────────────────────────────────────────────────
// Webhook helper — HMAC signed + auto retry
// ─────────────────────────────────────────────────────────

function fire_webhook($webhookUrl, $secret, $payload, $maxRetries = 3) {
    if (empty($webhookUrl) || !filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
        return ['ok' => false, 'error' => 'Invalid webhook URL'];
    }
    // HTTPS only for security (allow HTTP only for localhost testing)
    $scheme = parse_url($webhookUrl, PHP_URL_SCHEME);
    $host   = parse_url($webhookUrl, PHP_URL_HOST);
    if ($scheme !== 'https' && !in_array($host, ['localhost', '127.0.0.1'], true)) {
        return ['ok' => false, 'error' => 'HTTPS required'];
    }

    $body      = json_encode($payload, JSON_UNESCAPED_SLASHES);
    $signature = hash_hmac('sha256', $body, (string)$secret);

    $attempts  = 0;
    $lastError = '';

    while ($attempts < $maxRetries) {
        $attempts++;

        $ch = curl_init($webhookUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false, // security
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Webhook-Signature: sha256=' . $signature,
                'X-Webhook-Event: ' . ($payload['event'] ?? 'unknown'),
                'User-Agent: FamGateway-Webhook/1.0',
            ],
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            return ['ok' => true, 'status' => $code, 'attempts' => $attempts];
        }
        $lastError = $err ?: "HTTP $code";
        sleep(min($attempts * 2, 5)); // 2s, 4s, 5s
    }

    return ['ok' => false, 'error' => $lastError, 'attempts' => $attempts];
}

// Fire payment.success webhook to the order's owner
function fire_payment_webhook($database, $userId, $orderId, $order, $utr, $via = 'imap') {
    if (!$userId) return null;

    $user = $database->getReference('users/' . $userId)->getValue();
    if (!is_array($user)) return null;

    $url    = $user['webhook_url']    ?? ($user['settings']['webhook_url']    ?? '');
    $secret = $user['webhook_secret'] ?? ($user['settings']['webhook_secret'] ?? '');

    if (empty($url)) return null;

    $payload = [
        'event'         => 'payment.success',
        'order_id'      => $orderId,
        'amount'        => (float)($order['amount'] ?? 0),
        'utr'           => $utr,
        'status'        => 'paid',
        'paid_at'       => time(),
        'merchant_name' => $order['merchant_name'] ?? '',
        'user_id'       => $userId,
        'verified_via'  => $via,
    ];

    $result = fire_webhook($url, $secret, $payload);

    // Save delivery log
    try {
        $database->getReference('webhook_logs/' . $userId . '/' . $orderId)->set([
            'event'    => 'payment.success',
            'ok'       => $result['ok'],
            'status'   => $result['status']   ?? null,
            'error'    => $result['error']    ?? null,
            'attempts' => $result['attempts'] ?? 0,
            'at'       => time(),
        ]);
    } catch (\Throwable $e) { /* ignore log errors */ }

    return $result;
}
