<?php
require_once __DIR__ . '/../src/auth.php';
$user = require_auth(); // લોગિન થયેલો હોવો જોઈએ
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connect Account - FamGateway</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #fff; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { background: #1e293b; padding: 2rem; border-radius: 12px; width: 90%; max-width: 400px; }
        input { width: 100%; padding: 10px; margin: 10px 0; border-radius: 6px; border: 1px solid #334155; background: #0f172a; color: #fff; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #3b82f6; color: #fff; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 10px; }
        button:hover { background: #2563eb; }
        .status { margin-top: 15px; font-size: 14px; text-align: center; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="text-align: center;">Connect FamPay & Gmail</h2>
        <p style="font-size: 13px; color: #94a3b8; text-align: center;">ઓટોમેટિક પેમેન્ટ વેરિફિકેશન માટે આ માહિતી ભરો.</p>

        <form id="connectForm">
            <label>Gmail ID</label>
            <input type="email" id="gmail" placeholder="yourname@gmail.com" required>

            <label>Gmail App Password (16 letters)</label>
            <input type="password" id="app_password" placeholder="xxxx xxxx xxxx xxxx" required>

            <label>FamPay UPI ID</label>
            <input type="text" id="upi_id" placeholder="username@fam" required>

            <button type="submit" id="saveBtn">Save & Connect</button>
        </form>
        <div id="status" class="status"></div>
    </div>

    <script>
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
                upi_id: document.getElementById('upi_id').value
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
                    setTimeout(() => window.location.href = '/', 1500);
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
    </script>
</body>
</html>
