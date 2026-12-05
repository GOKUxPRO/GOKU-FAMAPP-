<?php
set_time_limit(0);
require __DIR__ . '/db.php';

echo "🚀 Worker Started...\n";

/**
 * Read credentials from EITHER location:
 *   - Register flow (api.php):  users/{uid}/email + users/{uid}/app_password
 *   - Settings flow (connect):  users/{uid}/settings/gmail + users/{uid}/settings/app_password
 */
function _get_creds(array $u): array {
    $email = $u['email']        ?? ($u['settings']['gmail']        ?? '');
    $enc   = $u['app_password'] ?? ($u['settings']['app_password'] ?? '');
    return [trim((string)$email), $enc];
}

while (true) {
    $processedCount = 0;
    $userCount      = 0;

    try {
        $allUsers = $database->getReference('users')->getValue() ?: [];
        $userCount = count($allUsers);
        echo "👥 Users in Firebase: {$userCount}\n";

        foreach ($allUsers as $userId => $user) {
            if (!is_array($user)) continue;

            // 🎯 BUG #1 FIX: missing status = treat as active (was: skip if not 'active')
            $status = strtolower(trim($user['status'] ?? 'active'));
            if ($status !== 'active') {
                echo "⏭️  Skipping {$userId} (status={$status})\n";
                continue;
            }

            list($email, $encPass) = _get_creds($user);
            if (!$email) {
                echo "⚠️  {$userId}: no email found\n";
                continue;
            }
            if (!$encPass) {
                echo "⚠️  {$userId} ({$email}): no app_password found\n";
                continue;
            }

            echo "🔐 Processing: {$email}\n";

            $pass = decrypt_pass($encPass);
            if (!$pass) {
                echo "❌ DECRYPT FAILED for {$email} — ENCRYPTION_KEY mismatch or corrupted\n";
                continue;
            }
            echo "✅ Decrypt OK (" . strlen($pass) . " chars)\n";

            // 🎯 BUG #2 FIX: remove DISABLE_AUTHENTICATOR — match working worker
            $inbox = @imap_open(
                "{imap.gmail.com:993/imap/ssl}INBOX",
                $email,
                $pass
            );

            if (!$inbox) {
                echo "❌ IMAP login failed for {$email}: " . imap_last_error() . "\n";
                continue;
            }
            echo "✅ IMAP connected: {$email}\n";

            // 🎯 Same filter as working worker — proven to work
            $emails = @imap_search($inbox, 'FROM "famapp"');

            if ($emails === false) {
                echo "🔍 imap_search returned FALSE (no emails or search error)\n";
                imap_close($inbox);
                continue;
            }
            if (empty($emails)) {
                echo "🔍 0 emails matched 'FROM famapp' filter\n";
                imap_close($inbox);
                continue;
            }

            echo "📬 " . count($emails) . " FamApp email(s) found\n";

            rsort($emails);
            $recentEmails = array_slice($emails, 0, 15);

            foreach ($recentEmails as $email_number) {
                $header = @imap_headerinfo($inbox, $email_number);
                if (!$header) continue;

                // 🎯 BUG #4 FIX (still in place): stable message_id, no time() fallback
                $rawMsgId = $header->message_id ?? '';
                if (empty($rawMsgId)) {
                    $rawMsgId = ($header->subject     ?? '')
                              . '|' . ($header->date  ?? '')
                              . '|' . ($header->fromaddress ?? '');
                }
                if (empty($rawMsgId)) continue;

                $message_id = md5($userId . '|' . $rawMsgId);

                if ($database->getReference('processed_emails/' . $message_id)->getValue()) {
                    continue;   // already processed
                }

                // Body fetch (multi-part safe) — same as working worker
                $body = @imap_fetchbody($inbox, $email_number, 1.2);
                if (!$body) {
                    $body = @imap_fetchbody($inbox, $email_number, 1);
                }
                $cleanBody = strip_tags(quoted_printable_decode((string)$body));
                $cleanBody = html_entity_decode($cleanBody, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $cleanBody = preg_replace('/\s+/', ' ', trim($cleanBody));

                // Amount parse — same regex as working worker
                $amount = 0;
                if (preg_match('/₹\s*([\d,]+(?:\.\d{1,2})?)/', $cleanBody, $m)) {
                    $amount = (float)str_replace(',', '', $m[1]);
                }

                if ($amount <= 0) {
                    echo "   ⏭️  Email #{$email_number}: no amount found, skipping (will retry)\n";
                    continue;   // BUG #5 FIX: don't mark processed
                }

                // UTR parse
                $utr = '';
                if (preg_match('/UTR\s*[:\-]?\s*(\d{10,15})/i', $cleanBody, $um)) {
                    $utr = trim($um[1]);
                }

                // Sender name
                $sender = "Unknown";
                if (preg_match(
                    '/from\s+([A-Za-z][A-Za-z0-9\s\.\-]{1,45}?)(?=\s*(?:Transaction|Txn|Date|Updated|Balance|If|on\s|$))/iu',
                    $cleanBody,
                    $sm
                )) {
                    $sender = trim($sm[1]);
                }

                $txnId = $utr !== '' ? $utr : ('MSG_' . substr($message_id, 0, 12));

                $database->getReference('payments/' . $userId)->push([
                    'amount'         => $amount,
                    'sender_name'    => $sender,
                    'transaction_id' => $txnId,
                    'utr'            => $utr,
                    'created_at'     => time(),
                    'source_msg_id'  => $message_id,
                ]);

                $database->getReference('processed_emails/' . $message_id)->set(time());

                echo "   ✅ Saved for {$email}: ₹{$amount} | UTR: {$utr}\n";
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
