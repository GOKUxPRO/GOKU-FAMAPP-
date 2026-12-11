<?php
set_time_limit(0);
require __DIR__ . '/db.php';

echo "🚀 Smart Worker Started...\n";

while (true) {
    $processedCount = 0;
    $activeAccounts = [];

    try {
        // 🔥 STEP 1: Fetch Fakt Pending Orders karo
        $allOrders = $database->getReference('orders')->getValue() ?: [];
        $now = time();

        foreach ($allOrders as $oid => $order) {
            if (($order['status'] ?? '') === 'pending') {
                $createdAt = $order['created_at'] ?? $now;
                
                if (($now - $createdAt) > 600) {
                    $database->getReference('orders/' . $oid . '/status')->set('expired');
                    echo "⏰ Order Expired: {$oid}\n";
                } else {
                    $uid = $order['user_id'] ?? '';
                    $accId = $order['account_id'] ?? 'default';
                    $upi = $order['upi_id'] ?? '';
                    $amount = (float)($order['amount'] ?? 0);

                    if ($uid && $upi) {
                        $key = $uid . '_' . $accId;
                        if (!isset($activeAccounts[$key])) {
                            $activeAccounts[$key] = [
                                'uid' => $uid,
                                'accId' => $accId,
                                'upi' => $upi,
                                'orders' => []
                            ];
                        }
                        $activeAccounts[$key]['orders'][$oid] = $amount;
                    }
                }
            }
        }

        if (empty($activeAccounts)) {
            echo "💤 No active pending orders. Sleeping 10s...\n";
            sleep(10);
            continue;
        }

        echo "🔍 Found " . count($activeAccounts) . " active account(s) to process.\n";

        // 🔥 STEP 2: Fakt Active Accounts ne check karo
        foreach ($activeAccounts as $data) {
            $userId = $data['uid'];
            $accId = $data['accId'];
            $expectedUpi = $data['upi'];
            $pendingOrders = $data['orders'];

            $user = $database->getReference('users/' . $userId)->getValue();
            if (!$user) continue;

            $email = '';
            $encPass = '';

            if (isset($user['accounts'][$accId])) {
                $email = $user['accounts'][$accId]['email'] ?? '';
                $encPass = $user['accounts'][$accId]['password'] ?? '';
            } else {
                $email = $user['settings']['gmail'] ?? ($user['email'] ?? '');
                $encPass = $user['settings']['app_password'] ?? ($user['app_password'] ?? '');
            }

            if (!$email || !$encPass) continue;

            $pass = decrypt_pass($encPass);
            if (!$pass) {
                echo "❌ DECRYPT FAILED for {$email}\n";
                continue;
            }

            echo "📧 Checking Gmail for Order Account: {$email} (Expected UPI: {$expectedUpi})\n";

            $inbox = @imap_open("{imap.gmail.com:993/imap/ssl}INBOX", $email, $pass);
            if (!$inbox) {
                echo "❌ IMAP Login Failed for {$email}\n";
                continue;
            }

            $emails = @imap_search($inbox, 'FROM "famapp"');
            if ($emails) {
                rsort($emails);
                $recentEmails = array_slice($emails, 0, 10);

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
                        'received_in'    => $expectedUpi
                    ]);

                    echo "   ✅ Saved Payment: ₹{$amount} | UTR: {$utr}\n";

                    $utrLockRef = 'utr_locks/' . md5($utr);
                    $existingLock = $database->getReference($utrLockRef)->getValue();

                    if ($existingLock) {
                        echo "   ⚠️ UTR {$utr} was already used. Skipping match.\n";
                    } else {
                        $matched = false;
                        foreach ($pendingOrders as $oid => $pendingAmount) {
                            if (abs($pendingAmount - $amount) < 0.01) {
                                $database->getReference('orders/' . $oid)->update([
                                    'status'       => 'paid',
                                    'is_completed' => true,
                                    'utr'          => $utr,
                                    'completed_at' => time(),
                                ]);
                                
                                $database->getReference($utrLockRef)->set($oid);
                                
                                echo "   🎯 Auto-matched Order: {$oid} → PAID\n";
                                $matched = true;

                                if ($accId !== 'default') {
                                    $currentCount = (int)($database->getReference("users/$userId/accounts/$accId/payment_count")->getValue() ?: 0);
                                    $database->getReference("users/$userId/accounts/$accId/payment_count")->set($currentCount + 1);
                                    echo "   🔄 Count updated for Account: {$accId}\n";
                                }

                                // 🔥 Send Telegram Notification for Payment Success
                                $chatId = $user['telegram_chat_id'] ?? '';
                                $botToken = $user['telegram_bot_token'] ?? '';
                                if ($chatId && $botToken) {
                                    $msg = "✅ *Payment Received!*\n\n💰 Amount: ₹{$amount}\n🆔 Order ID: {$oid}\n🧾 UTR: {$utr}\n🏦 UPI ID: {$expectedUpi}";
                                    @file_get_contents("https://api.telegram.org/bot{$botToken}/sendMessage?chat_id={$chatId}&text=" . urlencode($msg) . "&parse_mode=Markdown");
                                }
                                
                                break; 
                            }
                        }

                        if (!$matched) {
                            echo "   ⚠️  Amount ₹{$amount} matched, but no exact pending order found.\n";
                        }
                    }

                    $database->getReference('processed_emails/' . $message_id)->set(time());
                    $processedCount++;
                }
            }

            imap_close($inbox);
        }
    } catch (\Throwable $e) {
        echo "💥 Error: " . $e->getMessage() . "\n";
    }

    echo "Cycle complete. Accounts Checked: " . count($activeAccounts) . " | Processed: {$processedCount}. Sleeping 10s...\n\n";
    sleep(10);
}
