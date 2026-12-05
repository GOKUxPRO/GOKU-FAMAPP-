<?php
set_time_limit(0);
require __DIR__ . '/db.php';

echo "🚀 Worker Started...\n";

function _get_creds(array $u): array {
    $email = $u['email']        ?? ($u['settings']['gmail']        ?? '');
    $enc   = $u['app_password'] ?? ($u['settings']['app_password'] ?? '');
    return [trim((string)$email), $enc];
}

while (true) {
    $processedCount = 0;
    $userCount      = 0;

    try {
        $allUsers  = $database->getReference('users')->getValue() ?: [];
        $userCount = count($allUsers);
        echo "👥 Users in Firebase: {$userCount}\n";

        foreach ($allUsers as $userId => $user) {
            if (!is_array($user)) continue;

            $status = strtolower(trim($user['status'] ?? ($user['settings']['status'] ?? 'active')));
            if ($status !== 'active') continue;

            list($email, $encPass) = _get_creds($user);
            if (!$email || !$encPass) continue;

            echo "🔐 Processing: {$email}\n";

            $pass = decrypt_pass($encPass);
            if (!$pass) {
                echo "❌ DECRYPT FAILED for {$email}\n";
                continue;
            }

            $inbox = @imap_open("{imap.gmail.com:993/imap/ssl}INBOX", $email, $pass);
            if (!$inbox) {
                echo "❌ IMAP login failed for {$email}: " . imap_last_error() . "\n";
                continue;
            }

            $emails = @imap_search($inbox, 'FROM "famapp"');
            if ($emails === false || empty($emails)) {
                imap_close($inbox);
                continue;
            }

            echo "📬 " . count($emails) . " FamApp email(s) found\n";

            rsort($emails);
            $recentEmails = array_slice($emails, 0, 15);

            foreach ($recentEmails as $email_number) {
                $header = @imap_headerinfo($inbox, $email_number);
                if (!$header) continue;

                $rawMsgId = $header->message_id ?? ($header->subject ?? '') . '|' . ($header->date ?? '');
                if (empty($rawMsgId)) continue;
                $message_id = md5($userId . '|' . $rawMsgId);

                if ($database->getReference('processed_emails/' . $message_id)->getValue()) continue;

                $body = @imap_fetchbody($inbox, $email_number, 1.2);
                if (!$body) $body = @imap_fetchbody($inbox, $email_number, 1);
                $cleanBody = strip_tags(quoted_printable_decode((string)$body));
                $cleanBody = html_entity_decode($cleanBody, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $cleanBody = preg_replace('/\s+/', ' ', trim($cleanBody));

                $amount = 0;
                if (preg_match('/₹\s*([\d,]+(?:\.\d{1,2})?)/', $cleanBody, $m)) {
                    $amount = (float)str_replace(',', '', $m[1]);
                }
                if ($amount <= 0) continue;

                $utr = '';
                if (preg_match('/UTR\s*[:\-]?\s*(\d{10,15})/i', $cleanBody, $um)) {
                    $utr = trim($um[1]);
                }

                $sender = "Unknown";
                if (preg_match('/from\s+([A-Za-z][A-Za-z0-9\s\.\-]{1,45}?)(?=\s*(?:Transaction|Txn|Date|Updated|Balance|If|on\s|$))/iu', $cleanBody, $sm)) {
                    $sender = trim($sm[1]);
                }

                $txnId = $utr !== '' ? $utr : ('MSG_' . substr($message_id, 0, 12));

                // ── 1. Save Payment ───────────────────────
                $database->getReference('payments/' . $userId)->push([
                    'amount'         => $amount,
                    'sender_name'    => $sender,
                    'transaction_id' => $txnId,
                    'utr'            => $utr,
                    'created_at'     => time(),
                    'source_msg_id'  => $message_id,
                ]);

                echo "   ✅ Saved Payment: ₹{$amount} | UTR: {$utr}\n";

                // ── 2. 🔥 AUTO-MATCH PENDING ORDERS ──────
                // Je user na pending orders che, temathi amount match kare, ane status paid kari de
                $orders = $database->getReference('orders')->getValue() ?: [];
                $matchedOrders = 0;

                foreach ($orders as $oid => $o) {
                    if (
                        ($o['user_id'] ?? '')  === $userId &&
                        ($o['status'] ?? '')   === 'pending' &&
                        abs((float)($o['amount'] ?? 0) - $amount) < 0.01
                    ) {
                        $database->getReference('orders/' . $oid)->update([
                            'status'       => 'paid',
                            'is_completed' => true,
                            'utr'          => $txnId,
                            'completed_at' => time(),
                        ]);
                        echo "   🎯 Auto-matched Order: {$oid} → PAID\n";
                        $matchedOrders++;

                        // Ek payment = ek order. Break after first match.
                        break;
                    }
                }

                if ($matchedOrders === 0) {
                    echo "   ⚠️  No matching pending order found for ₹{$amount}\n";
                }

                // Mark processed only after everything
                $database->getReference('processed_emails/' . $message_id)->set(time());
                $processedCount++;
            }

            imap_close($inbox);
        }
    } catch (\Throwable $e) {
        echo "💥 Error: " . $e->getMessage() . "\n";
    }

    echo "Cycle complete. Users: {$userCount} | Processed: {$processedCount}. Sleeping 10s...\n\n";
    sleep(10);
}
