<?php
require_once __DIR__ . '/../src/auth.php';
$user = require_auth(); 
$uid = $user['uid'];

// ડેટાબેઝમાંથી જૂની ડિટેલ્સ લાવો
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '.json';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$userData = json_decode(curl_exec($ch), true);
curl_close($ch);

// સેફ્ટી ચેક
$settings = $userData['settings'] ?? [];
$existingGmail = $settings['gmail'] ?? '';
$existingUpi = $settings['upi_id'] ?? '';
$existingMerchant = $settings['merchant_name'] ?? 'GOKUxFAMAAP'; // 🔥 Navu field
$hasPassword = !empty($settings['app_password']);
$existingApiKey = $userData['api_key'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connect Account - FamGateway</title>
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
        .api-box { background: #0f172a; padding: 12px; border-radius: 6px; text-align: center; word-break: break-all; font-family: monospace; margin-bottom: 10px; border: 1px dashed #475569; color: #4ade80; }
        .btn-green { background: #10b981; }
        .btn-green:hover { background: #059669; }
        .btn-purple { background: #6366f1; margin-top: 8px;}
        .btn-purple:hover { background: #4f46e5; }
        .btn-back { background: #475569; margin-top: 15px; }
        .btn-back:hover { background: #334155; }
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

            <!-- 🔥 NEW: Merchant Name Input -->
            <label>Merchant Name (Payment Page par dekhashe)</label>
            <input type="text" id="merchant_name" placeholder="e.g. GOKUxFAMAAP" value="<?= htmlspecialchars($existingMerchant) ?>" required>

            <button type="submit" id="saveBtn">Save & Connect</button>
        </form>
        <div id="status" class="status"></div>

        <!-- API Key વાળું સેક્શન -->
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

        <button type="button" class="btn-back" onclick="window.location.href='/'">Back to Dashboard</button>
    </div>

    <script>
        // 1. ફોર્મ સેવ કરવાનું લોજિક
        document.getElementById('connectForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('saveBtn');
            const status = document.getElementById('status');
            
            btn.disabled = true;
            btn.textContent = 'Saving...';
            status.textContent = '';

            const data = {
                gmail: document.getElementById('gmail').value,
                app_password: document.getElementById('app_password').value,
                upi_id: document.getElementById('upi_id').value,
                merchant_name: document.getElementById('merchant_name').value // 🔥 Navu field
            };

            try {
                const res = await fetch('/api/connect.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                
                if (result.ok) {
                    status.style.color = '#4ade80';
                    status.textContent = 'Account connected successfully!';
                    document.getElementById('app_password').value = ''; 
                    
                    document.getElementById('apiKeySection').style.display = 'block';
                    
                } else {
                    throw new Error(result.error || 'Failed to save');
                }
            } catch (err) {
                status.style.color = '#ef4444';
                status.textContent = err.message;
            } finally {
                btn.disabled = false;
                btn.textContent = 'Save & Connect';
            }
        });

        // 2. API Key જનરેટ કરવાનું લોજિક
        document.getElementById('genKeyBtn').addEventListener('click', async () => {
            if(!confirm('Are you sure? જૂની કી કામ કરવાનું બંધ કરી દેશે.')) return;
            
            const btn = document.getElementById('genKeyBtn');
            btn.textContent = 'Generating...';
            btn.disabled = true;
            
            try {
                const res = await fetch('/api/generate_key.php', { method: 'POST' });
                const data = await res.json();
                if(data.ok) {
                    document.getElementById('apiKeyContainer').textContent = data.api_key;
                    btn.textContent = 'Generate New API Key';
                } else {
                    alert('Error: ' + data.error);
                    btn.textContent = 'Generate API Key';
                }
            } catch(e) {
                alert('Failed to generate key');
                btn.textContent = 'Generate API Key';
            } finally {
                btn.disabled = false;
            }
        });

        // 3. API Key કોપી કરવાનું લોજિક
        function copyKey() {
            const key = document.getElementById('apiKeyContainer').textContent.trim();
            if(key && key !== 'Not generated yet' && key !== 'Loading...') {
                navigator.clipboard.writeText(key);
                alert('API Key Copied! ✅');
            } else {
                alert('પહેલા API Key જનરેટ કરો.');
            }
        }
    </script>
</body>
</html>
