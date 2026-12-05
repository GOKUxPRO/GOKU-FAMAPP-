<?php
set_time_limit(0);
require __DIR__ . '/db.php';

echo "🚀 Worker Started...\n";

/**
 * Read credentials from EITHER location:
 *   - Register flow (api.php):  users/{uid}/email        + users/{uid}/app_password
 *   - Settings flow (connect):  users/{uid}/settings/gmail + users/{uid}/settings/app_password
 */
function _get_creds(array $u): array {
    $email = $u['email']              ?? ($u['settings']['gmail']        ?? '');
    $enc   = $u['app_password']       ?? ($u['settings']['app_password'] ?? '');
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
            if (!$pass) {
                echo "❌ Cannot decrypt password for {$email}\n";
                continue;
            }

            // ── Gmail IMAP login ─────────────────────────────
            $inbox = @imap_open(
                "{imap.gmail.com:993/imap/ssl}INBOX",
                $email,
                $pass,
                0, 1,
                ['DISABLE_AUTHENTICATOR' => 'GSSAPI']
            );

            if (!$inbox) {
                echo "❌ IMAP Login Failed for {$email}: " . imap_last_error() . "\n";
                continue;
            }

            $emails = @imap_search($inbox, 'FROM "famapp"');

            if ($emails) {
                rsort($emails);
                $recentEmails = array_slice($emails, 0, 15);

                foreach ($recentEmails as $email_number) {
                    $header = @imap_headerinfo($inbox, $email_number);
                    if (!$header) continue;

                    // ── BUG #4 FIX: stable, deterministic message_id ──
                    $rawMsgId = $header->message_id ?? '';
                    if (empty($rawMsgId)) {
                        // Fallback: hash of stable headers — NEVER time()
                        $rawMsgId = ($header->subject     ?? '')
                                  . '|' . ($header->date  ?? '')
                                  . '|' . ($header->fromaddress ?? '');
                    }
                    if (empty($rawMsgId)) {
                        continue; // can't dedupe safely → skip
                    }

                    $message_id = md5($userId . '|' . $rawMsgId);

                    // Duplicate check
                    if ($database->getReference('processed_emails/' . $message_id)->getValue()) {
                        continue;
                    }

                    // ── Body fetch (multi-part safe) ──────────
                    $body = @imap_fetchbody($inbox, $email_number, 1.2);
                    if (!$body) {
                        $body = @imap_fetchbody($inbox, $email_number, 1);
                    }
                    $cleanBody = strip_tags(quoted_printable_decode((string)$body));
                    $cleanBody = html_entity_decode($cleanBody, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $cleanBody = preg_replace('/\s+/', ' ', trim($cleanBody));

                    // ── Amount extract ────────────────────────
                    $amount = 0;
                    if (preg_match('/₹\s*([\d,]+(?:\.\d{1,2})?)/', $cleanBody, $matches)) {
                        $amount = (float)str_replace(',', '', $matches[1]);
                    }

                    // ── BUG #5 FIX: DO NOT mark processed if parse failed ──
                    if ($amount <= 0) {
                        continue;   // retry next cycle
                    }

                    // ── UTR extract ───────────────────────────
                    $utr = '';
                    if (preg_match('/UTR\s*[:\-]?\s*(\d{10,15})/i', $cleanBody, $utrMatch)) {
                        $utr = trim($utrMatch[1]);
                    }

                    // ── Sender name extract ───────────────────
                    $sender = "Unknown";
                    if (preg_match(
                        '/from\s+([A-Za-z][A-Za-z0-9\s\.\-]{1,45}?)(?=\s*(?:Transaction|Txn|Date|Updated|Balance|If|on\s|$))/iu',
                        $cleanBody,
                        $m
                    )) {
                        $sender = trim($m[1]);
                    }

                    // ── BUG #6 FIX: no fake AUTO_* — use real UTR ──
                    $txnId = $utr !== ''
                        ? $utr
                        : ('MSG_' . substr($message_id, 0, 12));

                    // ── Save payment ──────────────────────────
                    $database->getReference('payments/' . $userId)->push([
                        'amount'         => $amount,
                        'sender_name'    => $sender,
                        'transaction_id' => $txnId,
                        'utr'            => $utr,
                        'created_at'     => time(),
                        'source_msg_id'  => $message_id,
                    ]);

                    // ── BUG #5 FIX: mark processed ONLY after successful save ──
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
