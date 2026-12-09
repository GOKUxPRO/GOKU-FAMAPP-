<?php
require_once __DIR__ . '/../src/auth.php';
$user = require_auth(); 
$uid = $user['uid'];

// Fetch current webhook details
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '.json';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$userData = json_decode(curl_exec($ch), true);
curl_close($ch);

$existingWebhookUrl    = $userData['webhook_url']    ?? '';
$existingWebhookSecret = $userData['webhook_secret'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Webhooks - FamGateway</title>
    <style>
        /* Tamari screenshot jevi clean UI */
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        h1 { font-size: 24px; margin-bottom: 5px; }
        p.sub { color: #64748b; font-size: 14px; margin-bottom: 25px; }
        
        .card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; margin-bottom: 20px; background: #f8fafc; }
        .empty-state { text-align: center; color: #64748b; padding: 30px 0; border: 2px dashed #cbd5e1; border-radius: 10px; margin-bottom: 20px; display: <?= $existingWebhookUrl ? 'none' : 'block' ?>; }
        
        label { font-size: 14px; font-weight: 600; color: #334155; display: block; margin-bottom: 6px; }
        input { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; margin-bottom: 15px; box-sizing: border-box; }
        input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
        
        .btn { padding: 12px 20px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; font-size: 14px; transition: 0.2s; }
        .btn-primary { background: #0f172a; color: #fff; width: 100%; }
        .btn-primary:hover { background: #1e293b; }
        .btn-test { background: #3b82f6; color: #fff; margin-top: 10px; width: 100%; }
        .btn-test:hover { background: #2563eb; }
        
        .status { margin-top: 15px; font-size: 14px; text-align: center; font-weight: 500; }
        .secret-box { background: #e0f2fe; color: #0284c7; padding: 10px; border-radius: 6px; font-family: monospace; font-size: 13px; word-break: break-all; margin-top: 10px; display: flex; justify-content: space-between; align-items: center; }
        .copy-btn { background: none; border: none; color: #0284c7; cursor: pointer; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <h1>Webhooks</h1>
    <p class="sub">Receive real-time HTTP notifications when a payment is successful.</p>

    <div class="empty-state" id="emptyState">
        No webhooks configured.
    </div>

    <div class="card" id="webhookFormCard" style="display: <?= $existingWebhookUrl ? 'block' : 'block' ?>;">
        <form id="webhookForm">
            <label>Webhook Endpoint URL (HTTPS only)</label>
            <input type="url" id="webhookUrl" placeholder="https://your-server.com/webhook" value="<?= htmlspecialchars($existingWebhookUrl) ?>" required>
            
            <label>Signing Secret (Auto-generated if empty)</label>
            <input type="text" id="webhookSecret" placeholder="whsec_..." value="<?= htmlspecialchars($existingWebhookSecret) ?>">
            <small style="display:block; margin-top:-10px; margin-bottom:15px; color:#64748b;">Use this secret to verify the <code>X-Webhook-Signature</code> header.</small>

            <button type="submit" class="btn btn-primary" id="saveBtn">Save Webhook</button>
        </form>

        <button type="button" class="btn btn-test" id="testBtn" <?= $existingWebhookUrl ? '' : 'disabled' ?>>Send Test Webhook</button>
        <div id="status" class="status"></div>
    </div>
</div>

<script>
    const saveBtn = document.getElementById('saveBtn');
    const testBtn = document.getElementById('testBtn');
    const statusDiv = document.getElementById('status');

    // Save Webhook
    document.getElementById('webhookForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        saveBtn.disabled = true; saveBtn.textContent = 'Saving...'; statusDiv.textContent = '';

        const data = {
            webhook_url: document.getElementById('webhookUrl').value,
            webhook_secret: document.getElementById('webhookSecret').value
        };

        try {
            const res = await fetch('/api/save_webhook.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await res.json();
            
            if (result.ok) {
                statusDiv.style.color = '#10b981';
                statusDiv.textContent = '✅ Webhook saved successfully!';
                document.getElementById('webhookSecret').value = result.secret;
                testBtn.disabled = false;
                document.getElementById('emptyState').style.display = 'none';
            } else {
                throw new Error(result.error || 'Failed');
            }
        } catch (err) {
            statusDiv.style.color = '#ef4444';
            statusDiv.textContent = '❌ ' + err.message;
        } finally {
            saveBtn.disabled = false; saveBtn.textContent = 'Save Webhook';
        }
    });

    // Test Webhook
    testBtn.addEventListener('click', async () => {
        testBtn.disabled = true; testBtn.textContent = 'Sending...'; statusDiv.textContent = '';

        try {
            const res = await fetch('/api/test_webhook.php', { method: 'POST' });
            const data = await res.json();
            
            if (data.ok) {
                statusDiv.style.color = '#10b981';
                statusDiv.textContent = `✅ Delivered! (HTTP ${data.status})`;
            } else {
                statusDiv.style.color = '#ef4444';
                statusDiv.textContent = `❌ Failed: ${data.error}`;
            }
        } catch (e) {
            statusDiv.style.color = '#ef4444';
            statusDiv.textContent = '❌ Network error.';
        } finally {
            testBtn.disabled = false; testBtn.textContent = 'Send Test Webhook';
        }
    });
</script>
</body>
</html>
