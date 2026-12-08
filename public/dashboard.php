<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$user = require_auth();
$uid = $user['uid'];

// Fetch User API Key & Settings
$userData = $database->getReference('users/' . $uid)->getValue() ?: [];
$userApiKey = $userData['api_key'] ?? '';
$settings = $userData['settings'] ?? [];

$existingGmail = $settings['gmail'] ?? ($userData['email'] ?? '');
$existingUpi = $settings['upi_id'] ?? ($userData['upi_id'] ?? '');
$existingMerchant = $settings['merchant_name'] ?? ($userData['merchant_name'] ?? 'GOKUxFAMAAP');

// Fetch Orders & Stats
$ordersData = $database->getReference('orders')->getValue() ?: [];
$totalRevenue = 0; $totalRequests = 0; $successful = 0; $pending = 0;
$userOrders = [];

foreach ($ordersData as $oid => $order) {
    if (($order['user_id'] ?? '') === $uid) {
        $userOrders[$oid] = $order;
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

    <!-- 🔥 SIDEBAR -->
    <aside class="w-64 bg-[#0f172a] text-slate-300 flex flex-col h-full hidden md:flex">
        <!-- 🔥 LOGO ADDED HERE -->
        <div class="p-6 flex items-center border-b border-slate-800">
            <img src="assets/images/logo.png" alt="FamGateway" class="h-8 object-contain">
        </div>
        
        <nav class="flex-1 px-4 space-y-1 overflow-y-auto mt-4">
            <p class="text-xs font-bold text-slate-500 mb-2 px-3">MAIN</p>
            
            <a href="#" onclick="switchView('dashboard', this)" class="sidebar-link active flex items-center gap-3 px-3 py-2 rounded-lg transition hover:bg-slate-800">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>
            <a href="#" onclick="switchView('transactions', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Transactions
            </a>
            <a href="#" onclick="switchView('payment-links', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                Payment Links
            </a>
            <a href="#" onclick="switchView('api-keys', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                API Keys
            </a>
            <a href="#" onclick="switchView('webhooks', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                Webhooks
            </a>
            
            <p class="text-xs font-bold text-slate-500 mt-6 mb-2 px-3">SETTINGS</p>
            <a href="#" onclick="switchView('integrations', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Integrations
            </a>
            <a href="#" onclick="switchView('profile', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Profile
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full text-left px-3 py-2 text-red-400 hover:text-red-300 font-semibold flex items-center gap-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                Logout
            </button>
        </div>
    </aside>

    <!-- 🔥 MAIN CONTENT -->
    <main class="flex-1 h-full overflow-y-auto relative">
        <header class="bg-white border-b px-8 py-4 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-bold text-slate-800" id="pageTitle">Dashboard</h2>
            <div class="flex items-center gap-4">
                <button onclick="openApiModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-md hover:bg-blue-700">Get API Key</button>
                <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name=User') ?>" class="w-9 h-9 rounded-full border border-slate-200">
            </div>
        </header>

        <div class="p-8 max-w-6xl mx-auto">
            
            <!-- 🔥 VIEW: Dashboard -->
            <div id="view-dashboard">
                <h1 class="text-2xl font-bold text-slate-800 mb-1">Good morning, <?= explode(' ', $user['name'] ?? 'User')[0] ?> 👋</h1>
                <p class="text-slate-500 mb-6">Here's what's happening with your API today.</p>

                <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded-xl flex items-center justify-between mb-6">
                    <div class="flex items-center gap-2 text-sm font-semibold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        IMAP Not Configured. Please connect your Gmail to start verifying payments.
                    </div>
                    <button onclick="switchView('integrations')" class="bg-white text-yellow-800 border border-yellow-300 px-4 py-1.5 rounded-lg text-sm font-bold shadow-sm hover:bg-yellow-100">Configure</button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-xs font-bold text-slate-500">TOTAL REVENUE</p>
                            <div class="w-8 h-8 rounded-lg bg-green-100 text-green-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                        </div>
                        <h3 class="text-2xl font-extrabold text-green-600">₹<?= number_format($totalRevenue, 2) ?></h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-xs font-bold text-slate-500">TOTAL REQUESTS</p>
                            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg></div>
                        </div>
                        <h3 class="text-2xl font-extrabold text-slate-800"><?= $totalRequests ?></h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-xs font-bold text-slate-500">SUCCESSFUL</p>
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                        </div>
                        <h3 class="text-2xl font-extrabold text-slate-800"><?= $successful ?></h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-xs font-bold text-slate-500">FAILED / PENDING</p>
                            <div class="w-8 h-8 rounded-lg bg-red-100 text-red-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                        </div>
                        <h3 class="text-2xl font-extrabold text-red-500"><?= $pending ?></h3>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border p-6 shadow-sm">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Quick Setup Guide</h3>
                    <div class="flex gap-4 items-center bg-slate-50 p-4 rounded-xl border">
                        <div class="w-12 h-12 bg-red-600 rounded-full flex items-center justify-center text-white font-bold text-xl cursor-pointer hover:bg-red-700 transition">▶</div>
                        <div>
                            <p class="font-bold text-slate-800">Watch Tutorial</p>
                            <p class="text-sm text-slate-500">Learn how to setup IMAP and get your first payment.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🔥 VIEW: Transactions -->
            <div id="view-transactions" class="hidden">
                <div class="bg-white rounded-2xl border shadow-sm overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-sm border-b border-slate-200">
                                <th class="p-4 font-semibold">Order ID</th>
                                <th class="p-4 font-semibold">Amount</th>
                                <th class="p-4 font-semibold">UTR / Txn</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($userOrders)): ?>
                                <tr>
                                    <td colspan="5" class="p-12 text-center text-slate-400">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mb-4">
                                                <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                            </div>
                                            <p class="font-bold text-slate-600">No transactions found yet.</p>
                                            <p class="text-sm mt-1">Generate a payment link to get started.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($userOrders as $oid => $o): ?>
                                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                                        <td class="p-4 font-mono text-sm text-slate-700"><?= htmlspecialchars($oid) ?></td>
                                        <td class="p-4 font-bold text-slate-800">₹<?= number_format((float)($o['amount'] ?? 0), 2) ?></td>
                                        <td class="p-4 font-mono text-sm text-slate-500">
                                            <?= !empty($o['utr']) ? htmlspecialchars($o['utr']) : '<span class="text-slate-300">--</span>' ?>
                                        </td>
                                        <td class="p-4">
                                            <?php 
                                            $status = $o['status'] ?? 'pending';
                                            $badge = 'bg-yellow-100 text-yellow-700'; // Default Pending
                                            if ($status === 'paid') $badge = 'bg-green-100 text-green-700';
                                            if ($status === 'expired') $badge = 'bg-red-100 text-red-700';
                                            ?>
                                            <span class="px-3 py-1 rounded-full text-xs font-bold <?= $badge ?>">
                                                <?= ucfirst(htmlspecialchars($status)) ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-sm text-slate-500">
                                            <?= date('d M, h:i A', $o['created_at'] ?? time()) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 🔥 VIEW: Payment Links -->
            <div id="view-payment-links" class="hidden">
                <div class="bg-white p-6 rounded-2xl border shadow-sm max-w-lg">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Create Payment Link</h3>
                    <p class="text-sm text-slate-500 mb-4">Generate an instant checkout link to share with your customers.</p>
                    <div class="flex gap-2">
                        <input type="number" id="linkAmount" placeholder="Enter Amount (₹)" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500">
                        <button onclick="generateLink()" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold hover:bg-blue-700">Generate</button>
                    </div>
                    <div id="linkResultBox" class="hidden mt-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                        <p class="text-sm text-green-700 font-bold mb-2">Link Generated!</p>
                        <input type="text" id="generatedLinkInput" readonly class="w-full bg-white p-2 text-sm border rounded font-mono text-slate-600 mb-2">
                        <button onclick="copyGeneratedLink()" class="bg-green-600 text-white px-4 py-1.5 rounded text-sm font-bold hover:bg-green-700">Copy Link</button>
                    </div>
                </div>
            </div>

            <!-- 🔥 VIEW: API Keys -->
            <div id="view-api-keys" class="hidden">
                <div class="bg-white p-6 rounded-2xl border shadow-sm max-w-lg">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">API Keys</h3>
                    <p class="text-sm text-slate-500 mb-4">Use this key to authenticate your API requests.</p>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 mb-4 font-mono text-sm break-all flex justify-between items-center">
                        <span class="text-slate-600"><?= $userApiKey ?: 'Not generated yet' ?></span>
                        <?php if($userApiKey): ?><button onclick="navigator.clipboard.writeText('<?= $userApiKey ?>');showToast('Copied!')" class="text-blue-600 font-bold text-xs">Copy</button><?php endif; ?>
                    </div>
                    <button onclick="openApiModal()" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold hover:bg-blue-700">Generate New Key</button>
                </div>
            </div>

            <!-- 🔥 VIEW: Integrations -->
            <div id="view-integrations" class="hidden">
                <div class="bg-white p-6 rounded-2xl border shadow-sm max-w-lg">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Connect Gmail</h3>
                    <form id="connectForm" onsubmit="saveIntegration(event)">
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-700 mb-1">Gmail ID</label>
                            <input type="email" id="gmail" required value="<?= htmlspecialchars($existingGmail) ?>" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500" placeholder="yourname@gmail.com">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-700 mb-1">Gmail App Password</label>
                            <input type="password" id="app_password" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500" placeholder="Leave blank to keep current">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-700 mb-1">FamPay UPI ID</label>
                            <input type="text" id="upi_id" required value="<?= htmlspecialchars($existingUpi) ?>" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500" placeholder="username@fam">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-700 mb-1">Merchant Name</label>
                            <input type="text" id="merchant_name" required value="<?= htmlspecialchars($existingMerchant) ?>" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500" placeholder="Your Brand Name">
                        </div>
                        <button type="submit" id="saveIntBtn" class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold shadow-lg hover:bg-blue-700 transition">Save & Connect</button>
                    </form>
                </div>
            </div>

            <!-- 🔥 VIEW: Webhooks -->
            <div id="view-webhooks" class="hidden">
                 <div class="bg-white p-6 rounded-2xl border shadow-sm max-w-lg">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Webhooks</h3>
                    <p class="text-sm text-slate-500 mb-4">Receive real-time POST notifications when payments succeed.</p>
                    <input type="text" placeholder="https://your-server.com/webhook" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none mb-4 focus:border-blue-500">
                    <button onclick="showToast('Webhooks coming soon!')" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold hover:bg-blue-700">Save Webhook</button>
                </div>
            </div>

            <!-- 🔥 VIEW: Profile -->
            <div id="view-profile" class="hidden">
                 <div class="bg-white p-6 rounded-2xl border shadow-sm max-w-lg">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Profile Settings</h3>
                    <div class="flex items-center gap-4 mb-6">
                        <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name=User') ?>" class="w-16 h-16 rounded-full border">
                        <div>
                            <p class="font-bold text-lg"><?= htmlspecialchars($user['name'] ?? 'User') ?></p>
                            <p class="text-sm text-slate-500"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                        </div>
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

    <!-- 🔥 CUSTOM TOAST -->
    <div id="customToast" class="fixed bottom-5 left-1/2 transform -translate-x-1/2 bg-slate-900 text-white px-6 py-3 rounded-xl shadow-2xl font-semibold text-sm transition-all duration-300 opacity-0 pointer-events-none z-50 flex items-center gap-3">
        <svg id="toastIconSuccess" class="w-5 h-5 text-green-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        <svg id="toastIconError" class="w-5 h-5 text-red-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        <span id="toastMsg">Message</span>
    </div>

    <script>
        const USER_API_KEY = <?= json_encode($userApiKey) ?>;

        function showToast(message, type = 'success') {
            const toast = document.getElementById('customToast');
            const msg = document.getElementById('toastMsg');
            const iconS = document.getElementById('toastIconSuccess');
            const iconE = document.getElementById('toastIconError');
            
            msg.innerText = message;
            toast.classList.remove('opacity-0', 'pointer-events-none');
            toast.classList.add('opacity-100');
            
            if(type === 'error') {
                iconS.classList.add('hidden'); iconE.classList.remove('hidden');
                toast.classList.replace('bg-slate-900', 'bg-red-600');
            } else {
                iconE.classList.add('hidden'); iconS.classList.remove('hidden');
                toast.classList.replace('bg-red-600', 'bg-slate-900');
            }

            setTimeout(() => {
                toast.classList.remove('opacity-100');
                toast.classList.add('opacity-0', 'pointer-events-none');
            }, 3000);
        }

        const views = ['dashboard', 'transactions', 'payment-links', 'api-keys', 'integrations', 'webhooks', 'profile'];
        function switchView(viewName, btnElement = null) {
            views.forEach(v => document.getElementById('view-' + v).classList.add('hidden'));
            document.getElementById('view-' + viewName).classList.remove('hidden');
            
            const titles = { 'dashboard': 'Dashboard', 'transactions': 'Transactions', 'payment-links': 'Payment Links', 'api-keys': 'API Keys', 'integrations': 'Integrations', 'webhooks': 'Webhooks', 'profile': 'Profile' };
            document.getElementById('pageTitle').innerText = titles[viewName];

            document.querySelectorAll('.sidebar-link').forEach(el => {
                el.classList.remove('active', 'bg-blue-600', 'text-white', 'font-semibold');
                el.classList.add('hover:bg-slate-800', 'hover:text-white');
            });
            if(btnElement) {
                btnElement.classList.add('active', 'bg-blue-600', 'text-white', 'font-semibold');
                btnElement.classList.remove('hover:bg-slate-800', 'hover:text-white');
            }
        }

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
                    showToast('API Key Generated!');
                } else { 
                    showToast(result.error || 'Error generating key', 'error'); 
                }
            } catch(err) { 
                showToast('Network error', 'error'); 
            } finally { 
                btn.innerText = 'Generate Key'; 
                btn.disabled = false; 
            }
        }

        function copyKey() {
            navigator.clipboard.writeText(document.getElementById('apiKeyText').innerText);
            showToast('API Key copied to clipboard!');
        }

        async function saveIntegration(e) {
            e.preventDefault();
            const btn = document.getElementById('saveIntBtn');
            btn.innerText = 'Saving...'; btn.disabled = true;
            
            const data = {
                gmail: document.getElementById('gmail').value,
                app_password: document.getElementById('app_password').value,
                upi_id: document.getElementById('upi_id').value,
                merchant_name: document.getElementById('merchant_name').value
            };

            try {
                const res = await fetch('/api/connect.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
                const result = await res.json();
                if(result.ok) {
                    showToast('Settings saved successfully!');
                } else {
                    showToast(result.error || 'Failed to save', 'error');
                }
            } catch(e) {
                showToast('Network error', 'error');
            } finally {
                btn.innerText = 'Save & Connect'; btn.disabled = false;
            }
        }

        async function generateLink() {
            const amount = document.getElementById('linkAmount').value;
            if(!amount || amount <= 0) return showToast('Please enter a valid amount', 'error');
            
            if(!USER_API_KEY) {
                return showToast('Please generate an API Key first!', 'error');
            }

            try {
                const res = await fetch('api.php?action=create_order', { 
                    method: 'POST', 
                    headers: {'Content-Type': 'application/json'}, 
                    body: JSON.stringify({ amount: amount, api_key: USER_API_KEY })
                });

                const textResponse = await res.text(); 
                let data;
                
                try {
                    data = JSON.parse(textResponse);
                } catch (err) {
                    console.error("Server Error Response:", textResponse);
                    return showToast('Server Error. Check Console (F12)', 'error');
                }
                
                if(data.success) {
                    document.getElementById('generatedLinkInput').value = window.location.origin + '/checkout.php?order_id=' + data.order_id;
                    document.getElementById('linkResultBox').classList.remove('hidden');
                    showToast('Payment link generated!');
                } else {
                    showToast(data.error || 'Failed to generate link', 'error');
                }
            } catch(e) {
                console.error("Fetch Error:", e);
                showToast('Network error. Check connection.', 'error');
            }
        }

        function copyGeneratedLink() {
            const input = document.getElementById('generatedLinkInput');
            input.select();
            document.execCommand('copy');
            showToast('Payment link copied!');
        }
    </script>
</body>
</html>
