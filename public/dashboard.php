<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$user = require_auth();
$uid = $user['uid'];

$userApiKey = $database->getReference('users/' . $uid . '/api_key')->getValue() ?: '';

$ordersData = $database->getReference('orders')->getValue() ?: [];
$totalRevenue = 0; $totalRequests = 0; $successful = 0; $pending = 0;
$userOrders = [];

foreach ($ordersData as $oid => $order) {
    if (($order['user_id'] ?? '') === $uid) {
        $userOrders[$oid] = $order;
        $totalRequests++;
        $status = $order['status'] ?? 'pending';
        if ($status === 'paid') {
            $successful++; $totalRevenue += (float)($order['amount'] ?? 0);
        } elseif ($status === 'pending') {
            $pending++;
        }
    }
}

uasort($userOrders, function($a, $b) {
    return ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FamGateway</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Plus Jakarta Sans', sans-serif; } 
        .sidebar-link.active { background-color: #2563eb; color: #ffffff; font-weight: 600; }
    </style>
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">

    <aside class="w-64 bg-[#0f172a] text-slate-300 flex flex-col h-full hidden md:flex">
        <div class="p-6 text-xl font-extrabold text-white flex items-center gap-2"><span class="text-blue-500 text-2xl">F</span> FamGateway™</div>
        <nav class="flex-1 px-4 space-y-1 overflow-y-auto mt-4">
            <p class="text-xs font-bold text-slate-500 mb-2 px-3">MAIN</p>
            <a href="#" onclick="switchView('dashboard', this)" class="sidebar-link active flex items-center gap-3 px-3 py-2 rounded-lg transition hover:bg-slate-800">Dashboard</a>
            <a href="#" onclick="switchView('transactions', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Transactions</a>
            <a href="#" onclick="switchView('payment-links', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Payment Links</a>
            <a href="#" onclick="switchView('api-keys', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">API Keys</a>
            <a href="#" onclick="switchView('webhooks', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Webhooks</a>
            <p class="text-xs font-bold text-slate-500 mt-6 mb-2 px-3">SETTINGS</p>
            <a href="#" onclick="switchView('integrations', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Integrations</a>
            <a href="#" onclick="switchView('profile', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Profile</a>
        </nav>
        <div class="p-4 border-t border-slate-800"><button onclick="logout()" class="w-full text-left px-3 py-2 text-red-400 hover:text-red-300 font-semibold">Logout</button></div>
    </aside>

    <main class="flex-1 h-full overflow-y-auto relative">
        <header class="bg-white border-b px-8 py-4 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-bold text-slate-800" id="pageTitle">Dashboard</h2>
            <div class="flex items-center gap-4">
                <button onclick="openApiModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-md hover:bg-blue-700">Get API Key</button>
                <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name=User') ?>" class="w-9 h-9 rounded-full border border-slate-200">
            </div>
        </header>

        <div class="p-8 max-w-6xl mx-auto">
            <!-- VIEW: Dashboard -->
            <div id="view-dashboard">
                <h1 class="text-2xl font-bold text-slate-800 mb-1">Good morning, <?= explode(' ', $user['name'] ?? 'User')[0] ?> 👋</h1>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8 mt-6">
                    <div class="bg-white p-5 rounded-2xl border shadow-sm"><p class="text-xs font-bold text-slate-500 mb-2">TOTAL REVENUE</p><h3 class="text-2xl font-extrabold text-green-600">₹<?= number_format($totalRevenue, 2) ?></h3></div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm"><p class="text-xs font-bold text-slate-500 mb-2">TOTAL REQUESTS</p><h3 class="text-2xl font-extrabold text-slate-800"><?= $totalRequests ?></h3></div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm"><p class="text-xs font-bold text-slate-500 mb-2">SUCCESSFUL</p><h3 class="text-2xl font-extrabold text-slate-800"><?= $successful ?></h3></div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm"><p class="text-xs font-bold text-slate-500 mb-2">FAILED / PENDING</p><h3 class="text-2xl font-extrabold text-red-500"><?= $pending ?></h3></div>
                </div>
            </div>

            <!-- VIEW: Transactions -->
            <div id="view-transactions" class="hidden">
                <div class="bg-white rounded-2xl border shadow-sm overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead><tr class="bg-slate-50 text-slate-500 text-sm border-b"><th class="p-4">Order ID</th><th class="p-4">Amount</th><th class="p-4">UTR</th><th class="p-4">Status</th></tr></thead>
                        <tbody>
                            <?php if (empty($userOrders)): ?>
                                <tr><td colspan="4" class="p-8 text-center text-slate-400">No transactions found yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($userOrders as $oid => $o): ?>
                                    <tr class="border-b hover:bg-slate-50">
                                        <td class="p-4 font-mono text-sm"><?= htmlspecialchars($oid) ?></td>
                                        <td class="p-4 font-bold text-slate-800">₹<?= number_format((float)($o['amount'] ?? 0), 2) ?></td>
                                        <td class="p-4 font-mono text-sm"><?= !empty($o['utr']) ? htmlspecialchars($o['utr']) : '--' ?></td>
                                        <td class="p-4">
                                            <?php $st = $o['status'] ?? 'pending'; $bg = $st === 'paid' ? 'bg-green-100 text-green-700' : ($st === 'expired' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700'); ?>
                                            <span class="px-3 py-1 rounded-full text-xs font-bold <?= $bg ?>"><?= ucfirst($st) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- VIEW: Payment Links -->
            <div id="view-payment-links" class="hidden">
                <div class="bg-white p-6 rounded-2xl border shadow-sm max-w-lg">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Create Payment Link</h3>
                    <div class="flex gap-2">
                        <input type="number" id="linkAmount" placeholder="Amount (₹)" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500">
                        <button onclick="generateLink()" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold hover:bg-blue-700">Generate</button>
                    </div>
                    <div id="linkResultBox" class="hidden mt-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                        <input type="text" id="generatedLinkInput" readonly class="w-full bg-white p-2 text-sm border rounded font-mono mb-2">
                        <button onclick="copyGeneratedLink()" class="bg-green-600 text-white px-4 py-1.5 rounded font-bold text-sm">Copy Link</button>
                    </div>
                </div>
            </div>

            <!-- VIEW: API Keys & Integrations (Simplified for brevity) -->
            <div id="view-api-keys" class="hidden"><div class="bg-white p-6 rounded-2xl border max-w-lg"><button onclick="openApiModal()" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold">Generate Key</button></div></div>
            <div id="view-integrations" class="hidden"><div class="bg-white p-6 rounded-2xl border max-w-lg"><h3 class="font-bold mb-4">Connect Gmail</h3><form id="connectForm" onsubmit="saveIntegration(event)"><input type="email" id="gmail" placeholder="Gmail" required class="w-full border p-2 mb-2 rounded"><input type="password" id="app_password" placeholder="App Password" class="w-full border p-2 mb-2 rounded"><input type="text" id="upi_id" placeholder="UPI ID" required class="w-full border p-2 mb-2 rounded"><input type="text" id="merchant_name" placeholder="Merchant Name" required class="w-full border p-2 mb-2 rounded"><button type="submit" class="bg-blue-600 text-white w-full py-2 rounded font-bold">Save</button></form></div></div>
            <div id="view-webhooks" class="hidden"><div class="bg-white p-6 rounded-2xl border max-w-lg"><p>Coming soon</p></div></div>
            <div id="view-profile" class="hidden"><div class="bg-white p-6 rounded-2xl border max-w-lg"><p>Profile</p></div></div>
        </div>
    </main>

    <!-- API Modal -->
    <div id="apiModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 m-4 relative">
            <button onclick="closeApiModal()" class="absolute top-4 right-4 text-slate-400">✕</button>
            <h3 class="text-xl font-extrabold mb-4">Generate API Key</h3>
            <form id="apiForm" onsubmit="generateApiKey(event)">
                <input type="text" id="fullName" required placeholder="Full Name" class="w-full border p-2 mb-3 rounded">
                <input type="tel" id="whatsapp" required placeholder="WhatsApp" class="w-full border p-2 mb-3 rounded">
                <input type="text" id="pincode" required placeholder="Pin Code" class="w-full border p-2 mb-3 rounded">
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded font-bold">Generate</button>
            </form>
            <div id="keyResult" class="hidden mt-4">
                <div class="bg-slate-100 p-3 rounded font-mono text-sm break-all mb-2" id="apiKeyText"></div>
                <button onclick="copyKey()" class="w-full bg-slate-800 text-white py-2 rounded font-bold">Copy Key</button>
            </div>
        </div>
    </div>

    <script>
        const USER_API_KEY = <?= json_encode($userApiKey) ?>;

        function switchView(viewName, btnElement = null) {
            ['dashboard', 'transactions', 'payment-links', 'api-keys', 'integrations', 'webhooks', 'profile'].forEach(v => document.getElementById('view-' + v).classList.add('hidden'));
            document.getElementById('view-' + viewName).classList.remove('hidden');
            document.querySelectorAll('.sidebar-link').forEach(el => el.classList.remove('active', 'bg-blue-600', 'text-white'));
            if(btnElement) btnElement.classList.add('active', 'bg-blue-600', 'text-white');
        }

        function logout() { fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/'); }
        function openApiModal() { document.getElementById('apiModal').classList.remove('hidden'); document.getElementById('apiModal').classList.add('flex'); }
        function closeApiModal() { document.getElementById('apiModal').classList.add('hidden'); document.getElementById('apiModal').classList.remove('flex'); }

        async function generateApiKey(e) {
            e.preventDefault();
            const data = { name: document.getElementById('fullName').value, whatsapp: document.getElementById('whatsapp').value, pincode: document.getElementById('pincode').value };
            await fetch('/api/save_profile.php', { method: 'POST', body: JSON.stringify(data), headers: {'Content-Type': 'application/json'} });
            const res = await fetch('/api/generate_key.php', { method: 'POST' });
            const result = await res.json();
            if(result.ok) {
                document.getElementById('apiForm').classList.add('hidden');
                document.getElementById('keyResult').classList.remove('hidden');
                document.getElementById('apiKeyText').innerText = result.api_key;
            }
        }

        function copyKey() { navigator.clipboard.writeText(document.getElementById('apiKeyText').innerText); alert('Copied!'); }

        async function generateLink() {
            const amount = document.getElementById('linkAmount').value;
            if(!amount || amount <= 0) return alert('Enter valid amount');
            if(!USER_API_KEY) return alert('Generate API Key first!');

            try {
                const res = await fetch('api.php?action=create_order', { 
                    method: 'POST', headers: {'Content-Type': 'application/json'}, 
                    body: JSON.stringify({ amount: amount, api_key: USER_API_KEY })
                });
                const data = await res.json();
                if(data.success) {
                    document.getElementById('generatedLinkInput').value = window.location.origin + '/checkout.php?order_id=' + data.order_id;
                    document.getElementById('linkResultBox').classList.remove('hidden');
                } else { alert(data.error); }
            } catch(e) { alert("Network Error"); }
        }

        function copyGeneratedLink() { document.getElementById('generatedLinkInput').select(); document.execCommand('copy'); alert('Copied!'); }
    </script>
</body>
</html>
