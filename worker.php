<?php
set_time_limit(0);
require __DIR__ . '/db.php';

echo "🚀 Worker Started...\n";

function _get_creds(array $u): array {
    $email = $u['email'] ?? ($u['settings']['gmail'] ?? '');
    $enc   = $u['app_password'] ?? ($u['settings']['app_password'] ?? '');
    $upi   = $u['upi_id'] ?? ($u['settings']['upi_id'] ?? '');
    return [trim((string)$email), $enc, $upi];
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

            // 🔥 Check Accounts System
            $accounts = $user['accounts'] ?? [];
            $gmailAccountsToCheck = [];

            if (!empty($accounts)) {
                foreach ($accounts as $accId => $acc) {
                    if (!empty($acc['email']) && !empty($acc['password'])) {
                        $gmailAccountsToCheck[] = [
                            'email' => $acc['email'],
                            'pass' => decrypt_pass($acc['password']),
                            'id' => $accId,
                            'upi' => trim($acc['upi'] ?? '') // 🔥 Add UPI ID here
                        ];
                    }
                }
            } 
            
            // Fallback to old settings
            if (empty($gmailAccountsToCheck)) {
                list($email, $encPass, $upiId) = _get_creds($user);
                if ($email && $encPass) {
                    $gmailAccountsToCheck[] = [
                        'email' => $email,
                        'pass' => decrypt_pass($encPass),
                        'id' => 'default',
                        'upi' => trim($upiId)
                    ];
                }
            }

            foreach ($gmailAccountsToCheck as $accData) {
                $email = $accData['email'];
                $pass = $accData['pass'];
                $accId = $accData['id'];
                $accountUpi = $accData['upi']; // Current account's UPI ID

                if (!$pass) {
                    echo "❌ DECRYPT FAILED for {$email}\n";
                    continue;
                }

                echo "🔐 Processing: {$email} | UPI: {$accountUpi}\n";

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
                    if (preg_match('/UTR\s*[:\-]?\s*([A-Za-z0-9]{8,25})/i', $cleanBody, $um)) {
                        $utr = trim($um[1]);
                    }
                    if (empty($utr) && preg_match('/(?:Transaction ID|Txn ID)\s*[:\-]?\s*([A-Za-z0-9]{8,25})/i', $cleanBody, $tm)) {
                        $utr = trim($tm[1]);
                    }

                    $sender = "Unknown";
                    if (preg_match('/from\s+([A-Za-z][A-Za-z0-9\s\.\-]{1,45}?)(?=\s*(?:Transaction|Txn|Date|Updated|Balance|If|on\s|$))/iu', $cleanBody, $sm)) {
                        $sender = trim($sm[1]);
                    }

                    $txnId = $utr ?: ('MSG_' . substr($message_id, 0, 12));

                    $database->getReference('payments/' . $userId)->push([
                        'amount'         => $amount,
                        'sender_name'    => $sender,
                        'transaction_id' => $txnId,
                        'utr'            => $utr,
                        'created_at'     => time(),
                        'source_msg_id'  => $message_id,
                        'received_in'    => $accountUpi // 🔥 Save which UPI received this payment
                    ]);

                    echo "   ✅ Saved Payment: ₹{$amount} | UTR: {$utr}\n";

                    // Auto-Match Pending Orders
                    $orders = $database->getReference('orders')->getValue() ?: [];
                    $matchedOrders = 0;

                    foreach ($orders as $oid => $o) {
                        $orderUserId = $o['user_id'] ?? '';
                        $orderUpiId  = trim($o['upi_id'] ?? ''); 
                        
                        // 🔥 CRITICAL FIX: Match Amount AND UPI ID strictly!
                        $isUpiMatch = (empty($orderUpiId) || $orderUpiId === $accountUpi);

                        if (
                            $orderUserId === $userId && 
                            ($o['status'] ?? '') === 'pending' && 
                            abs((float)($o['amount'] ?? 0) - $amount) < 0.01 &&
                            $isUpiMatch
                        ) {
                            $database->getReference('orders/' . $oid)->update([
                                'status'       => 'paid',
                                'is_completed' => true,
                                'utr'          => $utr,
                                'completed_at' => time(),
                            ]);
                            echo "   🎯 Auto-matched Order: {$oid} → PAID\n";
                            $matchedOrders++;

                            // 🔥 Increment Payment Count for this specific account
                            if ($accId !== 'default') {
                                $currentCount = (int)($database->getReference("users/$userId/accounts/$accId/payment_count")->getValue() ?: 0);
                                $database->getReference("users/$userId/accounts/$accId/payment_count")->set($currentCount + 1);
                                echo "   🔄 Payment count updated for Account: {$accId} ({$currentCount}+1)\n";
                            }
                            break;
                        }
                    }

                    if ($matchedOrders === 0) {
                        echo "   ⚠️  No matching pending order found for ₹{$amount} (UPI: {$accountUpi})\n";
                    }

                    $database->getReference('processed_emails/' . $message_id)->set(time());
                    $processedCount++;
                }

                imap_close($inbox);
            }
        }
    } catch (\Throwable $e) {
        echo "💥 Error: " . $e->getMessage() . "\n";
    }

    echo "Cycle complete. Users: {$userCount} | Processed: {$processedCount}. Sleeping 10s...\n\n";
    sleep(10);
}
