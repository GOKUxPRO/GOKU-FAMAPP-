<?php
set_time_limit(0);
require __DIR__ . '/db.php';
require __DIR__ . '/src/webhook.php';

echo "🚀 Smart Worker Started...\n";

while (true) {
    try {
        $now = time();
        $orders = $database->getReference('orders')->getValue() ?: [];
        $activeUsers = [];

        // 1. Pending orders expire karo + active users collect karo
        foreach ($orders as $oid => $order) {
            if (($order['status'] ?? '') === 'pending') {
                $createdAt = $order['created_at'] ?? $now;
                if (($now - $createdAt) > 600) {
                    $database->getReference('orders/' . $oid . '/status')->set('expired');
                    echo "⏰ Order Expired: {$oid}\n";
                } else {
                    $uid = $order['user_id'] ?? '';
                    if ($uid) $activeUsers[$uid] = true;
                }
            }
        }

        if (empty($activeUsers)) {
            echo "💤 No active pending orders. Sleeping 10s...\n";
            sleep(10);
            continue;
        }

        echo "🔍 Checking emails for " . count($activeUsers) . " active user(s)...\n";

        // 2. Fakt active users na Gmail check karo
        foreach (array_keys($activeUsers) as $userId) {
            $user = $database->getReference('users/' . $userId)->getValue();
            if (!is_array($user)) continue;

            $email   = $user['email']        ?? ($user['settings']['gmail']        ?? '');
            $encPass = $user['app_password'] ?? ($user['settings']['app_password'] ?? '');

            if (!$email || !$encPass) continue;

            $pass = decrypt_pass($encPass);
            if (!$pass) continue;

            $inbox = @imap_open("{imap.gmail.com:993/imap/ssl}INBOX", $email, $pass);
            if (!$inbox) continue;

            $emails = @imap_search($inbox, 'FROM "famapp"');
            if ($emails) {
                rsort($emails);
                foreach (array_slice($emails, 0, 5) as $email_number) {
                    $header = @imap_headerinfo($inbox, $email_number);
                    if (!$header) continue;

                    $rawMsgId = $header->message_id ?? '';
                    if (empty($rawMsgId)) continue;
                    $message_id = md5($userId . '|' . $rawMsgId);

                    if ($database->getReference('processed_emails/' . $message_id)->getValue()) continue;

                    $body = @imap_fetchbody($inbox, $email_number, 1.2);
                    if (!$body) $body = @imap_fetchbody($inbox, $email_number, 1);
                    $cleanBody = strip_tags(quoted_printable_decode((string)$body));

                    $amount = 0;
                    if (preg_match('/₹\s*([\d,]+(?:\.\d{1,2})?)/', $cleanBody, $m)) {
                        $amount = (float)str_replace(',', '', $m[1]);
                    }
                    if ($amount <= 0) continue;

                    $utr = '';
                    if (preg_match('/UTR\s*[:\-]?\s*([A-Za-z0-9]{8,25})/i', $cleanBody, $um)) $utr = trim($um[1]);
                    if (empty($utr) && preg_match('/(?:Transaction ID|Txn ID)\s*[:\-]?\s*([A-Za-z0-9]{8,25})/i', $cleanBody, $tm)) $utr = trim($tm[1]);

                    $txnId = $utr ?: ('MSG_' . substr($message_id, 0, 12));

                    // 🔥 UTR reuse check — same UTR bija order ma na vaapraay
                    if ($database->getReference('used_utrs/' . $txnId)->getValue()) {
                        $database->getReference('processed_emails/' . $message_id)->set(time());
                        continue;
                    }

                    // 3. Match current pending orders
                    foreach ($orders as $oid => $o) {
                        if (
                            ($o['user_id'] ?? '') === $userId &&
                            ($o['status'] ?? '') === 'pending' &&
                            abs((float)($o['amount'] ?? 0) - $amount) < 0.01
                        ) {
                            $database->getReference('orders/' . $oid)->update([
                                'status'       => 'paid',
                                'utr'          => $txnId,
                                'completed_at' => time(),
                                'verified_via' => 'imap',
                            ]);
                            $database->getReference('used_utrs/' . $txnId)->set([
                                'order_id' => $oid,
                                'at'       => time(),
                            ]);

                            echo "   ✅ Auto-Matched: {$oid} | ₹{$amount}\n";

                            // 🔥 FIRE WEBHOOK
                            try {
                                $whRes = fire_payment_webhook($database, $userId, $oid, $o, $txnId, 'imap');
                                if ($whRes) {
                                    echo "      🔔 Webhook: " . ($whRes['ok']
                                        ? 'OK (' . $whRes['status'] . ')'
                                        : 'FAILED (' . ($whRes['error'] ?? 'unknown') . ')') . "\n";
                                }
                            } catch (\Throwable $we) {
                                echo "      ⚠️ Webhook error: " . $we->getMessage() . "\n";
                            }
                            break;
                        }
                    }

                    $database->getReference('processed_emails/' . $message_id)->set(time());
                }
            }
            imap_close($inbox);
        }
    } catch (\Throwable $e) {
        echo "💥 Error: " . $e->getMessage() . "\n";
    }

    echo "Cycle complete. Sleeping 10s...\n\n";
    sleep(10);
}
