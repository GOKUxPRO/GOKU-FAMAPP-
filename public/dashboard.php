<?php
// 🔥 FIX: Login Session ne 30 divas sudhi save rakhva mate
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(2592000, '/', '', false, true);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$user = require_auth();
$uid = $user['uid'];

// 🔥 Firebase thi user na badha orders fetch karo
$ordersData = $database->getReference('orders')->getValue() ?: [];
$totalRevenue = 0;
$totalRequests = 0;
$successful = 0;
$pending = 0;

foreach ($ordersData as $order) {
    // Fakt aa user na orders count karo
    if (($order['user_id'] ?? '') === $uid) {
        $totalRequests++;
        $status = $order['status'] ?? 'pending';
        
        if ($status === 'paid') {
            $successful++;
            $totalRevenue += (float)($order['amount'] ?? 0);
        } elseif ($status === 'pending') {
            $pending++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FamGateway</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">

    <!-- 🔥 SIDEBAR -->
    <aside class="w-64 bg-[#0f172a] text-slate-300 flex flex-col h-full hidden md:flex">
        <div class="p-6 text-xl font-extrabold text-white flex items-center gap-2">
            <span class="text-blue-500 text-2xl">F</span> FamGateway™
        </div>
        
        <nav class="flex-1 px-4 space-y-1 overflow-y-auto mt-4">
            <p class="text-xs font-bold text-slate-500 mb-2 px-3">MAIN</p>
            <a href="#" class="flex items-center gap-3 px-3 py-2 bg-blue-600 text-white rounded-lg font-semibold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>
            <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Transactions</a>
            <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Payment Links</a>
            <a href="#" onclick="openApiModal()" class="flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">API Keys</a>
            <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Webhooks</a>
            
            <p class="text-xs font-bold text-slate-500 mt-6 mb-2 px-3">SETTINGS</p>
            <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Integrations</a>
            <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Profile</a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full text-left px-3 py-2 text-red-400 hover:text-red-300 font-semibold">Logout</button>
        </div>
    </aside>

    <!-- 🔥 MAIN CONTENT -->
    <main class="flex-1 h-full overflow-y-auto">
        <!-- Topbar -->
        <header class="bg-white border-b px-8 py-4 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-bold text-slate-800">Dashboard</h2>
            <div class="flex items-center gap-4">
                <button onclick="openApiModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-md hover:bg-blue-700">Get API Key</button>
                <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name=User') ?>" class="w-9 h-9 rounded-full border border-slate-200">
            </div>
        </header>

        <div class="p-8 max-w-6xl mx-auto">
            <!-- Welcome -->
            <h1 class="text-2xl font-bold text-slate-800 mb-1">Good morning, <?= explode(' ', $user['name'] ?? 'User')[0] ?> 👋</h1>
            <p class="text-slate-500 mb-6">Here's what's happening with your API today.</p>

            <!-- Warning Banner -->
            <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded-xl flex items-center justify-between mb-6">
                <div class="flex items-center gap-2 text-sm font-semibold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    IMAP Not Configured. Please connect your Gmail to start verifying payments.
                </div>
                <button class="bg-white text-yellow-800 border border-yellow-300 px-4 py-1.5 rounded-lg text-sm font-bold shadow-sm">Configure</button>
            </div>

            <!-- 🔥 DYNAMIC Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white p-5 rounded-2xl border shadow-sm">
                    <p class="text-xs font-bold text-slate-500 mb-2">TOTAL REVENUE</p>
                    <h3 class="text-2xl font-extrabold text-green-600">₹<?= number_format($totalRevenue, 2) ?></h3>
                </div>
                <div class="bg-white p-5 rounded-2xl border shadow-sm">
                    <p class="text-xs font-bold text-slate-500 mb-2">TOTAL REQUESTS</p>
                    <h3 class="text-2xl font-extrabold text-slate-800"><?= $totalRequests ?></h3>
                </div>
                <div class="bg-white p-5 rounded-2xl border shadow-sm">
                    <p class="text-xs font-bold text-slate-500 mb-2">SUCCESSFUL</p>
                    <h3 class="text-2xl font-extrabold text-slate-800"><?= $successful ?></h3>
                </div>
                <div class="bg-white p-5 rounded-2xl border shadow-sm">
                    <p class="text-xs font-bold text-slate-500 mb-2">FAILED / PENDING</p>
                    <h3 class="text-2xl font-extrabold text-red-500"><?= $pending ?></h3>
                </div>
            </div>

            <!-- Quick Setup Guide -->
            <div class="bg-white rounded-2xl border p-6 shadow-sm">
                <h3 class="font-bold text-lg mb-4 text-slate-800">Quick Setup Guide</h3>
                <div class="flex gap-4 items-center bg-slate-50 p-4 rounded-xl border">
                    <div class="w-12 h-12 bg-red-600 rounded-full flex items-center justify-center text-white font-bold text-xl cursor-pointer">▶</div>
                    <div>
                        <p class="font-bold text-slate-800">Watch Tutorial</p>
                        <p class="text-sm text-slate-500">Learn how to setup IMAP and get your first payment.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- 🔥 GET API KEY MODAL -->
    <div id="apiModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 m-4 relative">
            <button onclick="closeApiModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600">✕</button>
            <h3 class="text-xl font-extrabold text-slate-800 mb-1">Generate API Key</h3>
            <p class="text-sm text-slate-500 mb-6">Please provide your details to generate the API key.</p>
            
            <form id="apiForm" onsubmit="generateApiKey(event)">
                <div class="mb-4">
                    <label class="block text-sm font-bold text-slate-700 mb-1">Full Name</label>
                    <input type="text" id="fullName" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 focus:border-blue-500 outline-none transition" placeholder="e.g. Meet Parmar">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-bold text-slate-700 mb-1">WhatsApp Number</label>
                    <input type="tel" id="whatsapp" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 focus:border-blue-500 outline-none transition" placeholder="e.g. 9876543210">
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-bold text-slate-700 mb-1">Pin Code</label>
                    <input type="text" id="pincode" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 focus:border-blue-500 outline-none transition" placeholder="e.g. 382355">
                </div>
                <button type="submit" id="genBtn" class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold shadow-lg hover:bg-blue-700 transition">Generate Key</button>
            </form>

            <div id="keyResult" class="hidden mt-6">
                <p class="text-sm font-bold text-green-600 mb-2">✅ API Key Generated Successfully!</p>
                <div class="bg-slate-100 p-3 rounded-lg font-mono text-sm break-all border border-slate-200" id="apiKeyText"></div>
                <button onclick="copyKey()" class="mt-3 w-full bg-slate-800 text-white py-2 rounded-lg font-bold text-sm">Copy API Key</button>
            </div>
        </div>
    </div>

    <script>
        function logout() { fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/'); }
        function openApiModal() { document.getElementById('apiModal').classList.remove('hidden'); document.getElementById('apiModal').classList.add('flex'); }
        function closeApiModal() { document.getElementById('apiModal').classList.add('hidden'); document.getElementById('apiModal').classList.remove('flex'); }

        async function generateApiKey(e) {
            e.preventDefault();
            const btn = document.getElementById('genBtn');
            btn.innerText = 'Generating...'; btn.disabled = true;
            const data = { name: document.getElementById('fullName').value, whatsapp: document.getElementById('whatsapp').value, pincode: document.getElementById('pincode').value };

            try {
                await fetch('/api/save_profile.php', { method: 'POST', body: JSON.stringify(data), headers: {'Content-Type': 'application/json'} });
                const res = await fetch('/api/generate_key.php', { method: 'POST' });
                const result = await res.json();

                if(result.ok) {
                    document.getElementById('apiForm').classList.add('hidden');
                    document.getElementById('keyResult').classList.remove('hidden');
                    document.getElementById('apiKeyText').innerText = result.api_key;
                } else { alert('Error generating key'); }
            } catch(err) { alert('Network error'); } finally { btn.innerText = 'Generate Key'; btn.disabled = false; }
        }

        function copyKey() {
            navigator.clipboard.writeText(document.getElementById('apiKeyText').innerText);
            alert('Copied!');
        }
    </script>
</body>
</html>
