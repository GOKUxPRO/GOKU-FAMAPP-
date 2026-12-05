<?php
set_time_limit(0);
require __DIR__ . '/db.php';

echo "🚀 Worker Started...\n";

function _get_creds(array $u): array {
    // Settings-flow (connect.php) uses settings/gmail + settings/app_password
    // Register-flow (api.php) uses flat email + app_password
    $email = $u['email'] ?? ($u['settings']['gmail'] ?? '');
    $enc   = $u['app_password'] ?? ($u['settings']['app_password'] ?? '');
    return [trim((string)$email), $enc];
}

while (true) {
    $processedCount = 0;
    try {
        $allUsers = $database->getReference('users')->getValue() ?: [];

        foreach ($allUsers as $userId => $user) {
            if (!is_array($user)) continue;
            if (strtolower(trim($user['status'] ?? '')) !== 'active') continue;

            list($email, $encPass) = _get_creds($user);
            if (!$email || !$encPass) continue;
            $pass = decrypt_pass($encPass);
            if (!$pass) { echo "❌ Cannot decrypt for {$email}\n"; continue; }

            $inbox = @imap_open("{imap.gmail.com:993/imap/ssl}INBOX", $email, $pass, 0, 1, ['DISABLE_AUTHENTICATOR' => 'GSSAPI']);
            if (!$inbox) { echo "❌ IMAP Login Failed for {$email}: " . imap_last_error() . "\n"; continue; }

            $emails = @imap_search($inbox, 'FROM "famapp"');
            if ($emails) {
                rsort($emails);
                foreach (array_slice($emails, 0, 15) as $email_number) {
                    $header = @imap_headerinfo($inbox, $email_number);
                    if (!$header) continue;

                    // BUG #4 FIX: stable, deterministic message_id — NEVER time()
                    $rawMsgId = $header->message_id ?? '';
                    if (empty($rawMsgId)) {
                        $rawMsgId = ($header->subject ?? '') . '|' . ($header->date ?? '') . '|' . ($header->fromaddress ?? '');
                    }
                    if (empty($rawMsgId)) { continue; } // can't dedupe safely → skip
                    $message_id = md5($userId . '|' . $rawMsgId);

                    if ($database->getReference('processed_emails/' . $message_id)->getValue()) continue;

                    // Multi-part safe body fetch
                    $body = @imap_fetchbody($inbox, $email_number, 1.2);
                    if (!$body) $body = @imap_fetchbody($inbox, $email_number, 1);
                    $cleanBody = strip_tags(quoted_printable_decode((string)$body));
                    $cleanBody = html_entity_decode($cleanBody, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $cleanBody = preg_replace('/\s+/', ' ', trim($cleanBody));

                    $amount = 0;
                    if (preg_match('/₹\s*([\d,]+(?:\.\d{1,2})?)/', $cleanBody, $m)) {
                        $amount = (float)str_replace(',', '', $m[1]);
                    }

                    // BUG #5 FIX: if no amount → do NOT mark processed (retry next cycle)
                    if ($amount <= 0) continue;

                    $utr = '';
                    if (preg_match('/UTR\s*[:\-]?\s*(\d{10,15})/i', $cleanBody, $um)) $utr = trim($um[1]);

                    $sender = "Unknown";
                    if (preg_match('/from\s+([A-Za-z][A-Za-z0-9\s\.\-]{1,45}?)(?=\s*(?:Transaction|Txn|Date|Updated|Balance|If|on\s|$))/iu', $cleanBody, $sm)) {
                        $sender = trim($sm[1]);
                    }

                    // BUG #6 FIX: no fake AUTO_* — use real UTR or transparent MSG_ hash
                    $txnId = $utr ?: ('MSG_' . substr($message_id, 0, 12));

                    $database->getReference('payments/' . $userId)->push([
                        'amount'         => $amount,
                        'sender_name'    => $sender,
                        'transaction_id' => $txnId,
                        'utr'            => $utr,
                        'created_at'     => time(),
                        'source_msg_id'  => $message_id,
                    ]);

                    // BUG #5 FIX: mark processed ONLY after successful save
                    $database->getReference('processed_emails/' . $message_id)->set(time());
                    echo "✅ Saved for {$email}: ₹{$amount} | UTR: {$utr}\n";
                    $processedCount++;
                }
            }
            imap_close($inbox);
        }
    } catch (\Throwable $e) {
        echo "💥 Error: " . $e->getMessage() . "\n";
    }
    echo "Cycle complete. Processed: {$processedCount}. Sleeping 25s...\n";
    sleep(25);
}
