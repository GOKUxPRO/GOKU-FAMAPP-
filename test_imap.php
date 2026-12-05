<?php
/**
 * ONE-TIME DIAGNOSTIC — delete after use
 * URL: https://your-app.railway.app/test_imap.php
 */
require __DIR__ . '/db.php';

header('Content-Type: text/plain; charset=utf-8');

echo "=== STEP 1: IMAP extension ===\n";
echo extension_loaded('imap') ? "✅ imap extension loaded\n" : "❌ imap extension MISSING\n";

echo "\n=== STEP 2: ENCRYPTION_KEY check ===\n";
$key = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : '(undefined)';
echo "ENCRYPTION_KEY defined: " . (defined('ENCRYPTION_KEY') ? 'YES' : 'NO') . "\n";
echo "First 10 chars: " . substr($key, 0, 10) . "...\n";

echo "\n=== STEP 3: All users in Firebase ===\n";
$users = $database->getReference('users')->getValue() ?: [];
echo "Total users: " . count($users) . "\n\n";

foreach ($users as $uid => $u) {
    if (!is_array($u)) continue;
    echo "── User: $uid\n";
    echo "   status    : " . ($u['status'] ?? '(none)') . "\n";

    $email = $u['email']              ?? ($u['settings']['gmail']        ?? '');
    $enc   = $u['app_password']       ?? ($u['settings']['app_password'] ?? '');
    echo "   email     : " . ($email ?: '❌ MISSING') . "\n";
    echo "   enc_pass  : " . ($enc ? substr($enc, 0, 30) . '...' : '❌ MISSING') . "\n";

    if (!$email || !$enc) { echo "   ❌ Skipping — no creds\n\n"; continue; }

    $pass = decrypt_pass($enc);
    echo "   decrypted : " . ($pass ? "✅ " . strlen($pass) . " chars" : "❌ DECRYPT FAILED") . "\n";
    if (!$pass) { echo "\n"; continue; }

    echo "\n   === IMAP test ===\n";
    $inbox = @imap_open("{imap.gmail.com:993/imap/ssl}INBOX", $email, $pass, 0, 1, ['DISABLE_AUTHENTICATOR' => 'GSSAPI']);
    if (!$inbox) {
        echo "   ❌ IMAP login failed: " . imap_last_error() . "\n\n";
        continue;
    }
    echo "   ✅ IMAP connected\n";

    // Total emails in inbox
    $total = @imap_num_msg($inbox);
    echo "   Total emails in INBOX: $total\n";

    // Try several search filters
    $filters = ['ALL', 'FROM "famapp"', 'FROM "fam"', 'SUBJECT "fam"', 'SUBJECT "payment"', 'SUBJECT "received"'];
    foreach ($filters as $f) {
        $r = @imap_search($inbox, $f);
        $c = $r ? count($r) : 0;
        echo "   Search '$f' → $c match(es)\n";
    }

    // Show last 5 emails' senders + subjects
    echo "\n   === Last 5 emails (sender + subject) ===\n";
    $all = @imap_search($inbox, 'ALL');
    if ($all) {
        rsort($all);
        foreach (array_slice($all, 0, 5) as $n) {
            $h = @imap_headerinfo($inbox, $n);
            if (!$h) continue;
            $from = $h->from[0]->mailbox ?? '' ;
            $host = $h->from[0]->host ?? '';
            $subj = isset($h->subject) ? imap_utf8($h->subject) : '';
            echo "   From: {$from}@{$host}\n   Subj: " . substr($subj, 0, 60) . "\n   ---\n";
        }
    } else {
        echo "   (no emails found)\n";
    }

    imap_close($inbox);
    echo "\n";
}

echo "=== DONE ===\n";
