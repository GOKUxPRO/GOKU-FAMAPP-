<?php
$settings = $userData['settings'] ?? [];
$existingGmail = $settings['gmail'] ?? '';
$existingUpi = $settings['upi_id'] ?? '';
$isImapConnected = !empty($existingGmail) && !empty($settings['app_password']);
?>

<div class="mb-6">
    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Integrations</h1>
    <p class="text-sm text-slate-500">Connect your FamPay Gmail to automate real-time UPI payment verification.</p>
</div>

<div class="bg-white rounded-2xl border shadow-sm p-5 md:p-8 max-w-3xl">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-3 border-b pb-4">
        <div>
            <h3 class="font-bold text-base text-slate-800">Automated Payment Verification</h3>
            <p class="text-xs text-slate-500">Reads FamPay transaction alert emails via IMAP</p>
        </div>
        <span class="<?= $isImapConnected ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' ?> border text-xs font-bold px-3 py-1 rounded-full">
            <?= $isImapConnected ? 'Connected' : 'Not Connected' ?>
        </span>
    </div>

    <form id="connectForm" onsubmit="saveIntegration(event)">
        <div class="mb-4">
            <label class="block text-xs font-bold text-slate-700 mb-1">FamPay-linked Gmail Address</label>
            <input type="email" id="gmail" required value="<?= htmlspecialchars($existingGmail) ?>" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="your-fampay-email@gmail.com">
        </div>
        <div class="mb-4">
            <label class="block text-xs font-bold text-slate-700 mb-1">FamPay UPI ID</label>
            <input type="text" id="upi_id" required value="<?= htmlspecialchars($existingUpi) ?>" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="username@fam">
        </div>
        <div class="mb-4">
            <label class="block text-xs font-bold text-slate-700 mb-1">Google App Password (16-digit)</label>
            <input type="password" id="app_password" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="xxxx xxxx xxxx xxxx">
        </div>
        <button type="submit" id="saveIntBtn" class="bg-[#2563eb] text-white px-6 py-2 rounded-lg text-xs font-bold shadow hover:bg-blue-700">Verify & Connect</button>
    </form>
</div>

<script>
    async function saveIntegration(e) {
        e.preventDefault();
        const btn = document.getElementById('saveIntBtn');
        btn.innerText = 'Saving...'; btn.disabled = true;
        const data = {
            gmail: document.getElementById('gmail').value,
            app_password: document.getElementById('app_password').value,
            upi_id: document.getElementById('upi_id').value
        };
        try {
            const res = await fetch('/api/connect.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
            const result = await res.json();
            if(result.ok) { alert('Settings saved successfully!'); location.reload(); } 
            else { alert(result.error || 'Failed to save'); }
        } catch(e) { alert('Network error'); } finally { btn.innerText = 'Verify & Connect'; btn.disabled = false; }
    }
</script>
