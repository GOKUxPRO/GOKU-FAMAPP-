<?php
require_once __DIR__ . '/../src/auth.php';
$user = require_auth(); 
$uid = $user['uid'];

// Fetch old details
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '.json';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$userData = json_decode(curl_exec($ch), true);
curl_close($ch);

$settings = $userData['settings'] ?? [];
$existingGmail         = $settings['gmail']          ?? ($userData['email']          ?? '');
$existingUpi           = $settings['upi_id']         ?? ($userData['upi_id']         ?? '');
$existingMerchant      = $settings['merchant_name']  ?? ($userData['merchant_name']  ?? 'GOKUxFAMAAP');
$hasPassword           = !empty($settings['app_password']) || !empty($userData['app_password']);
$existingApiKey        = $userData['api_key'] ?? '';
$existingWebhookUrl    = $settings['webhook_url']    ?? ($userData['webhook_url']    ?? '');
$existingWebhookSecret = $settings['webhook_secret'] ?? ($userData['webhook_secret'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FamGateway</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #fff; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 20px 0; }
        .card { background: #1e293b; padding: 2rem; border-radius: 12px; width: 90%; max-width: 450px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        h2, h3 { text-align: center; margin-top: 0; }
        label { font-size: 14px; font-weight: 600; color: #cbd5e1; display: block; margin-top: 10px;}
        input { width: 100%; padding: 10px; margin: 5px 0 15px 0; border-radius: 6px; border: 1px solid #334155; background: #0f172a; color: #fff; box-sizing: border-box; }
        input:focus { outline: none; border-color: #3b82f6; }
        button { width: 100%; padding: 12px; background: #3b82f6; color: #fff; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.2s; }
        button:hover { background: #2563eb; }
        button:disabled { opacity: 0.6; cursor: not-allowed; }
        .status { margin-top: 15px; font-size: 14px; text-align: center; }
        .api-box { background: #0f172a; padding: 12px; border-radius: 6px; text-align: center; word-break: break-all; font-family: monospace; margin-bottom: 10px; border: 1px dashed #475569; color: #4ade80; font-size: 13px; }
        .btn-green { background: #10b981; }
        .btn-green:hover { background: #059669; }
        .btn-purple { background: #6366f1; margin-top: 8px;}
        .btn-purple:hover { background: #4f46e5; }
        .btn-back { background: #475569; margin-top: 15px; }
        .btn-back:hover { background: #334155; }
        .btn-indigo { background: #6366f1; margin-top: 8px; }
        .btn-indigo:hover { background: #4f46e5; }

        .link-generator-box { background: rgba(59,130,246,0.1); border: 1px solid rgba(59,130,246,0.3); padding: 15px; border-radius: 10px; margin-top: 15px; }
        .input-group { display: flex; gap: 10px; margin-bottom: 15px; }
        .input-group input { margin: 0; flex: 1; }
        .input-group button { width: auto; padding: 0 20px; white-space: nowrap; }
        .generated-link-box { display: none; background: #0f172a; padding: 12px; border-radius: 6px; text-align: center; word-break: break-all; font-family: monospace; margin-bottom: 10px; border: 1px solid #3b82f6; color: #60a5fa; font-size: 13px;}
    </style>
</head>
<body>
    <div class="card">
        <h2>Connect FamPay & Gmail</h2>
        <p style="font-size: 13px; color: #94a3b8; text-align: center; margin-bottom: 20px;">ઓટોમેટિક પેમેન્ટ વેરિફિકેશન માટે આ માહિતી ભરો.</p>

        <form id="connectForm">
            <label>Gmail ID</label>
            <input type="email" id="gmail" placeholder="yourname@gmail.com" value="<?= htmlspecialchars($existingGmail) ?>" required>

            <label>Gmail App Password (16 letters)</label>
            <input type="password" id="app_password" placeholder="જો બદલવો ના હોય તો ખાલી રાખો">
            <small style="color:#94a3b8; display:block; margin-top:-10px; margin-bottom:10px;">નવો પાસવર્ડ સેટ કરવા માટે જ આમાં લખો.</small>

            <label>FamPay UPI ID</label>
            <input type="text" id="upi_id" placeholder="username@fam" value="<?= htmlspecialchars($existingUpi) ?>" required>

            <label>Merchant Name (Payment Page par dekhashe)</label>
            <input type="text" id="merchant_name" placeholder="e.g. GOKUxFAMAAP" value="<?= htmlspecialchars($existingMerchant) ?>" required>

            <!-- 🔥 WEBHOOK FIELDS -->
            <label>Webhook URL (optional)</label>
            <input type="url" id="webhook_url" placeholder="https://your-server.com/webhook" value="<?= htmlspecialchars($existingWebhookUrl) ?>">
            <small style="color:#94a3b8; display:block; margin-top:-10px; margin-bottom:10px;">Payment success thay tyare ahinya HMAC signed POST thase.</small>

            <label>Webhook Secret (auto-generate if empty)</label>
            <input type="text" id="webhook_secret" placeholder="whsec_..." value="<?= htmlspecialchars($existingWebhookSecret) ?>">

            <button type="submit" id="saveBtn">Save & Connect</button>
        </form>

        <button type="button" id="testWebhookBtn" class="btn-indigo">
            🔔 Test Webhook
        </button>

        <div id="status" class="status"></div>

        <!-- API Key Section -->
        <div id="apiKeySection" style="display: <?= ($existingGmail && $hasPassword) ? 'block' : 'none'; ?>;">
            <hr style="border-color: #334155; margin: 25px 0;">
            <h3>Your API Key</h3>
            <div id="apiKeyContainer" class="api-box">
                <?= $existingApiKey ? htmlspecialchars($existingApiKey) : 'Not generated yet' ?>
            </div>
            
            <button type="button" id="genKeyBtn" class="btn-green">
                <?= $existingApiKey ? 'Generate New API Key' : 'Generate API Key' ?>
            </button>
            <button type="button" class="btn-purple" onclick="copyKey()">Copy Key</button>
        </div>

        <!-- Payment Link Generator -->
        <div id="paymentLinkSection" style="display: <?= $existingApiKey ? 'block' : 'none'; ?>;">
            <hr style="border-color: #334155; margin: 25px 0;">
            <h3>Create Payment Link</h3>
            <p style="font-size: 12px; color: #94a3b8; text-align: center; margin-top: -10px; margin-bottom: 15px;">Generate a link to send to your customers.</p>
            
            <div class="link-generator-box">
                <div class="input-group">
                    <input type="number" id="linkAmount" placeholder="Enter Amount (₹)" min="1" step="1">
                    <button type="button" id="genLinkBtn" class="btn-green">Generate</button>
                </div>
                
                <div id="linkResult" style="display: none;">
                    <div class="generated-link-box" id="generatedLink"></div>
                    <button type="button" class="btn-purple" onclick="copyPaymentLink()" style="margin-top: 0;">Copy Link</button>
                </div>
            </div>
        </div>

        <button type="button" class="btn-back" onclick="window.location.href='/'">Back to Dashboard</button>
    </div>

    <script>
        const existingApiKey = "<?= $existingApiKey ?>";

        // 1. Save Form
        document.getElementById('connectForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('saveBtn');
            const status = document.getElementById('status');
            btn.disabled = true; btn.textContent = 'Saving...'; status.textContent = '';

            const data = {
                gmail:          document.getElementById('gmail').value,
                app_password:   document.getElementById('app_password').value,
                upi_id:         document.getElementById('upi_id').value,
                merchant_name:  document.getElementById('merchant_name').value,
                webhook_url:    document.getElementById('webhook_url').value,
                webhook_secret: document.getElementById('webhook_secret').value,
            };

            try {
                const res = await fetch('/api/connect.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                
                if (result.ok) {
                    status.style.color = '#4ade80';
                    status.textContent = 'Account connected successfully!';
                    document.getElementById('app_password').value = ''; 
                    document.getElementById('apiKeySection').style.display = 'block';
                    window.location.reload();
                } else { throw new Error(result.error || 'Failed to save'); }
            } catch (err) {
                status.style.color = '#ef4444'; status.textContent = err.message;
            } finally { btn.disabled = false; btn.textContent = 'Save & Connect'; }
        });

        // 2. Generate API Key
        document.getElementById('genKeyBtn').addEventListener('click', async () => {
            if(!confirm('Are you sure? જૂની કી કામ કરવાનું બંધ કરી દેશે.')) return;
            const btn = document.getElementById('genKeyBtn');
            btn.textContent = 'Generating...'; btn.disabled = true;
            
            try {
                const res = await fetch('/api/generate_key.php', { method: 'POST' });
                const data = await res.json();
                if(data.ok) {
                    document.getElementById('apiKeyContainer').textContent = data.api_key;
                    btn.textContent = 'Generate New API Key';
                    document.getElementById('paymentLinkSection').style.display = 'block';
                    window.location.reload();
                } else { alert('Error: ' + data.error); btn.textContent = 'Generate API Key'; }
            } catch(e) { alert('Failed to generate key'); btn.textContent = 'Generate API Key'; } 
            finally { btn.disabled = false; }
        });

        // 3. Copy API Key
        function copyKey() {
            const key = document.getElementById('apiKeyContainer').textContent.trim();
            if(key && key !== 'Not generated yet') {
                navigator.clipboard.writeText(key);
                alert('API Key Copied! ✅');
            } else { alert('પહેલા API Key જનરેટ કરો.'); }
        }

        // 4. Generate Payment Link
        document.getElementById('genLinkBtn').addEventListener('click', async () => {
            const amount = document.getElementById('linkAmount').value;
            if(!amount || amount <= 0) return alert('Please enter a valid amount.');

            const btn = document.getElementById('genLinkBtn');
            btn.textContent = '...'; btn.disabled = true;

            try {
                const res = await fetch('api.php?action=create_order', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ api_key: existingApiKey, amount: amount })
                });
                const data = await res.json();

                if(data.success) {
                    const baseUrl = window.location.origin;
                    const payLink = `${baseUrl}/checkout.php?order_id=${data.order_id}`;
                    document.getElementById('generatedLink').textContent = payLink;
                    document.getElementById('linkResult').style.display = 'block';
                } else {
                    alert('Error: ' + data.error);
                }
            } catch(e) {
                alert('Network error. Could not generate link.');
            } finally {
                btn.textContent = 'Generate'; btn.disabled = false;
            }
        });

        // 5. Copy Payment Link
        function copyPaymentLink() {
            const link = document.getElementById('generatedLink').textContent.trim();
            if(link) {
                navigator.clipboard.writeText(link);
                alert('Payment Link Copied! ✅');
            }
        }

        // 6. 🔥 TEST WEBHOOK
        document.getElementById('testWebhookBtn').addEventListener('click', async () => {
            const btn = document.getElementById('testWebhookBtn');
            const status = document.getElementById('status');
            btn.disabled = true; btn.textContent = 'Sending...';
            status.style.color = '#94a3b8';
            status.textContent = 'Firing test webhook...';

            try {
                const res  = await fetch('/api/test_webhook.php', { method: 'POST' });
                const data = await res.json();
                if (data.ok) {
                    status.style.color = '#4ade80';
                    status.textContent = `✅ Webhook delivered (HTTP ${data.status}, ${data.attempts} attempt${data.attempts>1?'s':''})`;
                } else {
                    status.style.color = '#ef4444';
                    status.textContent = `❌ Failed: ${data.error || 'unknown'} (${data.attempts || 0} attempts)`;
                }
            } catch (e) {
                status.style.color = '#ef4444';
                status.textContent = 'Network error.';
            } finally {
                btn.disabled = false; btn.textContent = '🔔 Test Webhook';
            }
        });
    </script>
</body>
</html>
