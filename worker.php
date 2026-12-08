<?php
set_time_limit(0);
require __DIR__ . '/db.php';

echo "🚀 Smart Worker Started...\n";

while (true) {
    try {
        $now = time();
        $orders = $database->getReference('orders')->getValue() ?: [];
        $activeUsers = []; // Aa users na j email check thashe

        // 1. Orders check karo ane juna pending orders expire karo
        foreach ($orders as $oid => $order) {
            if (($order['status'] ?? '') === 'pending') {
                $createdAt = $order['created_at'] ?? $now;
                // Jo 10 minute (600 seconds) thai gaya hoy to expire karo
                if (($now - $createdAt) > 600) {
                    $database->getReference('orders/' . $oid . '/status')->set('expired');
                    echo "⏰ Order Expired: {$oid}\n";
                } else {
                    // Jo order valid pending che to e user ne active list ma nakho
                    $uid = $order['user_id'] ?? '';
                    if ($uid) $activeUsers[$uid] = true;
                }
            }
        }

        // Jo koi pending order j nathi, to traffic na karo
        if (empty($activeUsers)) {
            echo "💤 No active pending orders. Sleeping 10s...\n";
            sleep(10);
            continue;
        }

        echo "🔍 Checking emails for " . count($activeUsers) . " active user(s)...\n";

        // 2. Fakt active users na j Gmail check karo
        foreach (array_keys($activeUsers) as $userId) {
            $user = $database->getReference('users/' . $userId)->getValue();
            if (!is_array($user)) continue;

            $email = $user['email'] ?? ($user['settings']['gmail'] ?? '');
            $encPass = $user['app_password'] ?? ($user['settings']['app_password'] ?? '');
            
            if (!$email || !$encPass) continue;

            $pass = decrypt_pass($encPass);
            if (!$pass) continue;

            $inbox = @imap_open("{imap.gmail.com:993/imap/ssl}INBOX", $email, $pass);
            if (!$inbox) continue;

            $emails = @imap_search($inbox, 'FROM "famapp"');
            if ($emails) {
                rsort($emails);
                // Fakt chhelli 5 email check karo (kyuki aapde pending order mate j shodhiye chiye)
                foreach (array_slice($emails, 0, 5) as $email_number) {
                    $header = @imap_headerinfo($inbox, $email_number);
                    if (!$header) continue;

                    $rawMsgId = $header->message_id ?? '';
                    if (empty($rawMsgId)) continue;
                    $message_id = md5($userId . '|' . $rawMsgId);

                    // Jo pehla thi processed hoy to skip karo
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

                    // 3. Match only CURRENT pending orders for this user
                    foreach ($orders as $oid => $o) {
                        if (
                            ($o['user_id'] ?? '') === $userId && 
                            ($o['status'] ?? '') === 'pending' && 
                            abs((float)($o['amount'] ?? 0) - $amount) < 0.01
                        ) {
                            // Match zhalyo! Update karo
                            $database->getReference('orders/' . $oid)->update([
                                'status' => 'paid',
                                'utr' => $txnId,
                                'completed_at' => time(),
                            ]);
                            echo "   ✅ Auto-Matched: {$oid} | ₹{$amount}\n";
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
