<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$user = require_auth();
$uid = $user['uid'];

$userData = $database->getReference('users/' . $uid)->getValue() ?: [];
$userApiKey = $userData['api_key'] ?? '';
$settings = $userData['settings'] ?? [];
$profile = $userData['profile'] ?? [];

// Fetch Multi-Accounts Data
$existingAccounts = $database->getReference('users/' . $uid . '/accounts')->getValue() ?: [];

$existingGmail = $settings['gmail'] ?? ($userData['email'] ?? '');
$existingUpi = $settings['upi_id'] ?? ($userData['upi_id'] ?? '');
$existingMerchant = $settings['merchant_name'] ?? ($userData['merchant_name'] ?? 'GOKUxFAMAAP');
$isImapConnected = !empty($existingGmail) && !empty($settings['app_password']);

// Auto-sync Integrations account to Multi-Accounts if missing
if (!empty($existingGmail) && !empty($settings['app_password'])) {
    if (!isset($existingAccounts['default'])) {
        $existingAccounts['default'] = [
            'email' => $existingGmail,
            'upi' => $existingUpi,
            'merchant' => $existingMerchant,
            'priority' => 1,
            'payment_count' => 0,
            'password' => $settings['app_password']
        ];
        $database->getReference("users/$uid/accounts/default")->set($existingAccounts['default']);
    }
}

// 🔥 FIX: Strip encrypted password from accounts BEFORE sending to browser
$safeAccounts = [];
foreach ($existingAccounts as $id => $acc) {
    if (isset($acc['password'])) unset($acc['password']);
    $safeAccounts[$id] = $acc;
}

// 🔥 FIX: Masked key must match real prefix (gk_ OR pay_)
$maskedKey = 'Not generated yet';
if (!empty($userApiKey)) {
    $prefix = str_starts_with($userApiKey, 'pay_') ? 'pay_' : 'gk_';
    $maskedKey = $prefix . str_repeat('•', 24) . substr($userApiKey, -4);
}

// Telegram Details
$existingTgToken = $userData['telegram_bot_token'] ?? '';
$existingTgChatId = $userData['telegram_chat_id'] ?? '';

// Webhook Details
$existingWebhookUrl = $userData['webhook_url'] ?? '';
$existingWebhookSecret = $userData['webhook_secret'] ?? '';

$ordersData = $database->getReference('orders')->getValue() ?: [];
$totalRevenue = 0; $totalRequests = 0; $successful = 0; $pending = 0; $expired = 0;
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
        } elseif ($status === 'expired') {
            $expired++;
        }
    }
}
uasort($userOrders, function($a, $b) {
    return ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0);
});

$merchantId = 'MID-' . strtoupper(substr(md5($uid), 0, 10));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FamGateway</title>

    <link rel="icon" type="image/png" href="assets/images/G.png?v=4">
    <link rel="shortcut icon" type="image/png" href="assets/images/G.png?v=4">
    <link rel="apple-touch-icon" href="assets/images/G.png?v=4">

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; }
        .sidebar-link.active { background-color: #2563eb; color: #ffffff; font-weight: 600; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .no-scrollbar::-webkit-scrollbar { display: none; }

        #mobile-drawer { transition: transform 0.3s ease-in-out; }
        #mobile-drawer.open { transform: translateX(0); }
        #drawer-overlay { transition: opacity 0.3s ease-in-out; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">

    <!-- Desktop Sidebar -->
    <aside class="w-64 bg-[#0f172a] text-slate-300 flex-col h-full hidden lg:flex shrink-0">
        <div class="p-6 flex items-center border-b border-slate-800">
            <img src="assets/images/logo2.png" alt="FamGateway" class="h-8 object-contain">
        </div>

        <nav class="flex-1 px-3 space-y-1 overflow-y-auto py-4 no-scrollbar">
            <p class="text-[10px] font-bold text-slate-500 mb-2 px-3 tracking-wider uppercase">MAIN</p>
            <button onclick="switchView('dashboard', this)" class="sidebar-link active flex items-center gap-3 px-3 py-2 rounded-lg transition hover:bg-slate-800 w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </button>
            <button onclick="switchView('transactions', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Transactions
            </button>
            <button onclick="switchView('payment-links', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                Payment Links
            </button>
            <button onclick="switchView('api-keys', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                API Keys
            </button>
            <button onclick="switchView('webhooks', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                Webhooks
            </button>

            <p class="text-[10px] font-bold text-slate-500 mt-6 mb-2 px-3 tracking-wider uppercase">SETTINGS</p>
            <button onclick="switchView('integrations', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Integrations
            </button>
            <button onclick="switchView('multi-accounts', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Multi-Accounts
            </button>
            <button onclick="switchView('telegram', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                Telegram Bot
            </button>
            <button onclick="switchView('services', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path></svg>
                My Services
            </button>
            <button onclick="switchView('invoices', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Invoices
            </button>
            <button onclick="switchView('profile', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Profile
            </button>
            <button onclick="switchView('support', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Support Tickets
            </button>
            <button onclick="switchView('documentation', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                Documentation
            </button>
            <button onclick="switchView('status', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                System Status
            </button>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full flex items-center justify-center gap-2 px-3 py-2 bg-slate-800 hover:bg-red-500 hover:text-white text-red-400 rounded-lg transition font-semibold text-sm">
                Logout
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 h-full overflow-y-auto relative flex flex-col min-w-0">

        <header class="bg-white border-b px-4 md:px-8 py-4 flex justify-between items-center sticky top-0 z-30">
            <div class="flex items-center gap-4">
                <button onclick="toggleMobileDrawer()" class="lg:hidden text-slate-500 hover:text-slate-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <h2 class="text-lg md:text-xl font-bold text-slate-800" id="pageTitle">Dashboard</h2>
            </div>

            <div class="flex items-center gap-3 md:gap-4">
                <button onclick="openApiModal()" class="bg-[#2563eb] text-white px-3 md:px-4 py-2 rounded-lg font-bold text-xs md:text-sm shadow-md hover:bg-blue-700 transition hidden sm:block">Get API Key</button>
                <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user['name'] ?? 'User').'&background=0f172a&color=fff') ?>" class="w-8 h-8 md:w-9 md:h-9 rounded-full border border-slate-200 object-cover">
            </div>
        </header>

        <div class="p-4 md:p-8 flex-1">

            <!-- VIEW: DASHBOARD -->
            <div id="view-dashboard">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <!-- 🔥 FIX: htmlspecialchars on name (XSS) -->
                        <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Good evening, <?= htmlspecialchars(explode(' ', $user['name'] ?? 'User')[0] ?? 'User') ?> 👋</h1>
                        <p class="text-sm text-slate-500">Here's what's happening with your API today.</p>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <div class="bg-white border px-3 py-1.5 rounded-full text-xs font-semibold text-slate-600 flex items-center gap-2 shadow-sm">MID: <?= htmlspecialchars($merchantId) ?></div>
                        <div class="<?= $isImapConnected ? 'bg-emerald-50 border-emerald-200 text-emerald-600' : 'bg-orange-50 border-orange-200 text-orange-600' ?> border px-3 py-1.5 rounded-full text-xs font-bold flex items-center gap-1 shadow-sm">
                            <?= $isImapConnected ? 'IMAP Sync Healthy' : 'IMAP Not Configured' ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-[11px] font-bold text-slate-500 tracking-wider">TOTAL REVENUE</p>
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                        </div>
                        <h3 class="text-3xl font-extrabold text-emerald-500">₹<?= number_format($totalRevenue, 2) ?></h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-[11px] font-bold text-slate-500 tracking-wider">TOTAL REQUESTS</p>
                            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg></div>
                        </div>
                        <h3 class="text-3xl font-extrabold text-slate-800"><?= $totalRequests ?></h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-[11px] font-bold text-slate-500 tracking-wider">SUCCESSFUL</p>
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                        </div>
                        <h3 class="text-3xl font-extrabold text-slate-800"><?= $successful ?></h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-[11px] font-bold text-slate-500 tracking-wider">FAILED / PENDING</p>
                            <div class="w-8 h-8 rounded-lg bg-red-100 text-red-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                        </div>
                        <h3 class="text-3xl font-extrabold text-red-500"><?= $pending ?></h3>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border p-5 md:p-6 shadow-sm mb-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                        <div>
                            <h3 class="font-bold text-base md:text-lg text-slate-800 flex items-center gap-2"><svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg> Activity - Last 7 Days</h3>
                            <p class="text-xs text-slate-500 mt-1">API requests and revenue over time</p>
                        </div>
                    </div>
                    <div class="h-48 w-full border-b border-l border-slate-200 relative flex items-end">
                        <div class="absolute top-1/2 left-0 w-full border-t border-dashed border-blue-400"></div>
                        <div class="w-full flex justify-between px-2 pb-2 text-[10px] text-slate-400">
                            <span>Dec 02</span><span>Dec 03</span><span>Dec 04</span><span>Dec 05</span><span>Dec 06</span><span>Dec 07</span><span>Dec 08</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm overflow-hidden">
                    <div class="p-5 md:p-6 flex justify-between items-center border-b">
                        <div>
                            <h3 class="font-bold text-base md:text-lg text-slate-800 flex items-center gap-2">Recent Transactions</h3>
                            <p class="text-xs text-slate-500 mt-1">Your last 10 orders</p>
                        </div>
                        <button onclick="switchView('transactions')" class="border px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-slate-50 flex items-center gap-1">View All <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg></button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse whitespace-nowrap">
                            <thead><tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b"><th class="p-4 font-bold">Order ID</th><th class="p-4 font-bold">Bank RRN</th><th class="p-4 font-bold">Customer detail</th><th class="p-4 font-bold">Created on</th><th class="p-4 font-bold">Amount</th></tr></thead>
                            <tbody>
                                <?php if (empty($userOrders)): ?>
                                    <tr><td colspan="5" class="p-12 text-center text-slate-400"><div class="flex flex-col items-center justify-center"><div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mb-3"><svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg></div><p class="font-bold text-slate-600 text-sm">No transactions yet</p><p class="text-xs mt-1">Create your first payment link to get started</p></div></td></tr>
                                <?php else: ?>
                                    <?php $count = 0; foreach ($userOrders as $oid => $o): if($count >= 5) break; $count++; ?>
                                        <tr class="border-b hover:bg-slate-50 transition text-sm">
                                            <td class="p-4 font-mono text-slate-700"><?= htmlspecialchars($oid) ?></td>
                                            <td class="p-4 text-slate-500 font-mono text-xs"><?= !empty($o['utr']) ? htmlspecialchars(substr($o['utr'], 0, 12)) : '--' ?></td>
                                            <td class="p-4 text-slate-500 text-xs">Not provided</td>
                                            <td class="p-4 text-slate-500 text-xs"><?= date('M d, Y h:i A', $o['created_at'] ?? time()) ?></td>
                                            <td class="p-4 font-bold text-slate-800">₹<?= number_format((float)($o['amount'] ?? 0), 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- VIEW: TRANSACTIONS -->
            <div id="view-transactions" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Transactions</h1>
                    <p class="text-sm text-slate-500">View and manage all your payments.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
                    <div class="bg-white p-5 rounded-2xl border shadow-sm lg:col-span-2 flex flex-col justify-between">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs font-bold text-slate-500 tracking-wider flex items-center gap-1">Collected Amount (All Time)</p>
                                <h3 class="text-3xl font-extrabold text-emerald-500 mt-2">₹<?= number_format($totalRevenue, 2) ?></h3>
                                <p class="text-xs text-slate-500 mt-1">from <?= $successful ?> captured payments</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold text-slate-500 tracking-wider mb-2">Split by payment method</p>
                            <div class="flex items-center gap-2 text-xs font-semibold"><span class="w-2 h-2 rounded-full bg-blue-500"></span> UPI <span class="text-slate-400 ml-auto">100%</span></div>
                        </div>
                        <div class="w-16 h-16 rounded-full border-4 border-blue-500 flex items-center justify-center"></div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm overflow-hidden mb-6">
                    <div class="p-4 border-b flex gap-4 text-sm font-semibold text-slate-500 overflow-x-auto no-scrollbar">
                        <button class="text-blue-600 border-b-2 border-blue-600 pb-2 whitespace-nowrap">All</button>
                        <button class="hover:text-slate-800 pb-2 whitespace-nowrap">Captured</button>
                        <button class="hover:text-slate-800 pb-2 whitespace-nowrap">Expired</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse whitespace-nowrap">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b">
                                    <th class="p-4 font-bold">Order ID</th>
                                    <th class="p-4 font-bold">Amount</th>
                                    <th class="p-4 font-bold">UTR / Txn</th>
                                    <th class="p-4 font-bold">Status</th>
                                    <th class="p-4 font-bold">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($userOrders)): ?>
                                    <tr><td colspan="5" class="p-12 text-center text-slate-400">No transactions found</td></tr>
                                <?php else: ?>
                                    <?php foreach ($userOrders as $oid => $o): ?>
                                        <tr class="border-b hover:bg-slate-50 transition text-sm">
                                            <td class="p-4 font-mono text-slate-700"><?= htmlspecialchars($oid) ?></td>
                                            <td class="p-4 font-bold text-slate-800">₹<?= number_format((float)($o['amount'] ?? 0), 2) ?></td>
                                            <td class="p-4 text-slate-500 font-mono text-xs"><?= !empty($o['utr']) ? htmlspecialchars($o['utr']) : '--' ?></td>
                                            <td class="p-4">
                                                <?php $st = $o['status'] ?? 'pending'; $bg = $st === 'paid' ? 'bg-green-100 text-green-700' : ($st === 'expired' ? 'bg-slate-100 text-slate-700' : 'bg-yellow-100 text-yellow-700'); ?>
                                                <span class="px-2 py-1 rounded text-[10px] uppercase font-bold <?= $bg ?>"><?= htmlspecialchars($st) ?></span>
                                            </td>
                                            <td class="p-4 text-slate-500 text-xs"><?= date('M d, Y h:i A', $o['created_at'] ?? time()) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- VIEW: PAYMENT LINKS -->
            <div id="view-payment-links" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Payment Links</h1>
                    <p class="text-sm text-slate-500">Create and manage checkout URLs to share with your customers.</p>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm mb-6 p-5 md:p-6">
                    <h3 class="font-bold text-sm text-slate-800 mb-1 flex items-center gap-2">Generate Payment Link</h3>
                    <p class="text-xs text-slate-500 mb-4">Create an instant checkout link with auto-generated ID to share with your customers.</p>

                    <div class="flex flex-col md:flex-row gap-3 items-end">
                        <div class="w-full md:w-1/4">
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-slate-500 font-bold">₹</span>
                                <input type="number" id="linkAmount" placeholder="Amount" class="w-full border rounded-lg pl-7 pr-3 py-2 text-sm outline-none focus:border-blue-500 font-medium">
                            </div>
                        </div>
                        <button onclick="generateLink()" class="w-full md:w-auto bg-[#2563eb] text-white px-6 py-2 rounded-lg font-bold text-sm shadow-md hover:bg-blue-700 flex items-center justify-center gap-2 transition shrink-0">
                            Generate
                        </button>
                    </div>
                    <div id="linkResultBox" class="hidden mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg flex flex-col sm:flex-row justify-between items-center gap-3">
                        <p class="text-xs font-bold text-blue-800 break-all" id="generatedLinkText"></p>
                        <button onclick="copyGeneratedLink()" class="bg-blue-600 text-white px-4 py-1.5 rounded text-xs font-bold hover:bg-blue-700 shrink-0">Copy Link</button>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm p-5 md:p-6">
                    <h3 class="font-bold text-sm text-slate-800 mb-1 flex items-center gap-2">My Payment Links</h3>
                    <p class="text-xs text-slate-500 mb-4">Manage your active and expired payment links.</p>

                    <div class="overflow-x-auto border rounded-lg">
                        <table class="w-full text-left border-collapse whitespace-nowrap">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b">
                                    <th class="p-3 font-bold">Link (slug)</th>
                                    <th class="p-3 font-bold">Amount</th>
                                    <th class="p-3 font-bold">Status</th>
                                    <th class="p-3 font-bold">Created</th>
                                    <th class="p-3 font-bold">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($userOrders)): ?>
                                    <tr><td colspan="5" class="p-8 text-center text-slate-400">No payment links generated yet</td></tr>
                                <?php else: ?>
                                    <?php foreach($userOrders as $oid => $o): ?>
                                    <tr class="border-b text-sm hover:bg-slate-50">
                                        <td class="p-3"><span class="font-mono text-slate-800 font-medium"><?= htmlspecialchars($oid) ?></span></td>
                                        <td class="p-3 font-bold text-slate-800">₹<?= number_format((float)($o['amount'] ?? 0), 2) ?></td>
                                        <td class="p-3">
                                            <?php $st = $o['status'] ?? 'pending'; $bg = $st === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($st === 'expired' ? 'bg-slate-100 text-slate-700' : 'bg-yellow-100 text-yellow-700'); ?>
                                            <span class="px-2 py-1 rounded text-[10px] uppercase font-bold <?= $bg ?>"><?= htmlspecialchars($st) ?></span>
                                        </td>
                                        <td class="p-3 text-slate-500 text-xs"><?= date('M d, Y h:i A', $o['created_at'] ?? time()) ?></td>
                                        <td class="p-3">
                                            <button onclick="navigator.clipboard.writeText('<?= 'https://'.htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'localhost').'/checkout.php?order_id='.htmlspecialchars($oid) ?>'); showToast('Link Copied!')" class="text-blue-600 hover:bg-blue-50 p-1.5 rounded transition">Copy</button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- VIEW: API KEYS -->
            <div id="view-api-keys" class="hidden">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">API Keys</h1>
                        <p class="text-sm text-slate-500">Manage secret API credentials for your backend integrations.</p>
                    </div>
                </div>

                <?php if (!$isImapConnected): ?>
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 flex items-start gap-3">
                    <svg class="w-5 h-5 text-red-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <div>
                        <p class="text-sm font-bold text-red-800">Action Required: You must connect your FamPay Gmail App Password before you can view or use your API keys.</p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="bg-white rounded-2xl border shadow-sm mb-6 p-5 md:p-6">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-lg text-slate-800">Default Key</h3>
                            <span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active</span>
                        </div>
                    </div>

                    <div class="flex gap-2 mb-4 flex-wrap">
                        <button onclick="toggleApiKey()" class="border border-slate-200 text-slate-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-slate-50 flex items-center gap-1">Reveal</button>
                        <button onclick="copyApiKey()" class="border border-slate-200 text-slate-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-slate-50 flex items-center gap-1">Copy</button>
                        <button onclick="rollKey()" class="border border-red-200 text-red-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-red-50 flex items-center gap-1">Roll Key</button>
                    </div>

                    <div class="bg-slate-50 border rounded-lg p-3 flex items-center justify-between gap-3">
                        <span class="font-mono text-sm text-slate-600 tracking-widest break-all" id="apiKeyDisplay" data-key="<?= htmlspecialchars($userApiKey) ?>">
                            <?= htmlspecialchars($maskedKey) ?>
                        </span>
                        <span class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded shrink-0">Server Secret</span>
                    </div>
                </div>
            </div>

            <!-- VIEW: WEBHOOKS -->
            <div id="view-webhooks" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Webhooks</h1>
                    <p class="text-sm text-slate-500">Receive real-time HTTP notifications when a payment is successful.</p>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm p-5 md:p-8 max-w-3xl">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-3 border-b pb-4">
                        <div>
                            <h3 class="font-bold text-base text-slate-800">Webhook Endpoint</h3>
                            <p class="text-xs text-slate-500">HMAC signed POST requests</p>
                        </div>
                        <span id="webhookStatusBadge" class="<?= $existingWebhookUrl ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' ?> border text-xs font-bold px-3 py-1 rounded-full">
                            <?= $existingWebhookUrl ? 'Active' : 'Not Configured' ?>
                        </span>
                    </div>

                    <form id="webhookForm" onsubmit="saveWebhook(event)">
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Webhook URL (HTTPS only)</label>
                            <input type="url" id="webhookUrl" required value="<?= htmlspecialchars($existingWebhookUrl) ?>" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="https://your-server.com/webhook">
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Signing Secret (Auto-generated if empty)</label>
                            <input type="text" id="webhookSecret" value="<?= htmlspecialchars($existingWebhookSecret) ?>" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="whsec_...">
                            <p class="text-[10px] text-slate-500 mt-1">Use this secret to verify the X-Webhook-Signature header.</p>
                        </div>

                        <div class="flex flex-col sm:flex-row justify-end mt-6 border-t pt-4 gap-3">
                            <button type="button" onclick="testWebhook()" id="testWebhookBtn" class="bg-slate-100 text-slate-700 border border-slate-300 px-6 py-2 rounded-lg text-xs font-bold shadow-sm hover:bg-slate-200 flex items-center justify-center gap-2 transition <?= empty($existingWebhookUrl) ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= empty($existingWebhookUrl) ? 'disabled' : '' ?>>
                                Send Test Webhook
                            </button>
                            <button type="submit" id="saveWebhookBtn" class="bg-[#2563eb] text-white px-6 py-2 rounded-lg text-xs font-bold shadow hover:bg-blue-700 flex items-center justify-center gap-2 transition">
                                Save Webhook
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- VIEW: INTEGRATIONS -->
            <div id="view-integrations" class="hidden">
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

                        <input type="hidden" id="merchant_name" value="<?= htmlspecialchars($existingMerchant) ?>">

                        <div class="flex justify-end mt-6 border-t pt-4">
                            <button type="submit" id="saveIntBtn" class="bg-[#2563eb] text-white px-6 py-2 rounded-lg text-xs font-bold shadow hover:bg-blue-700 flex items-center gap-2">
                                Verify & Connect
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- VIEW: MULTI-ACCOUNTS -->
            <div id="view-multi-accounts" class="hidden">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Multi-Account Manager</h1>
                        <p class="text-sm text-slate-500">Set priorities. System auto-switches to next account after 8 payments.</p>
                    </div>
                    <button onclick="openAccountModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-md hover:bg-blue-700 transition w-full md:w-auto">+ Add Account</button>
                </div>

                <div id="accountsList" class="flex flex-col gap-3">
                    <!-- JS thi list ahiya aavshe -->
                </div>
            </div>

            <!-- VIEW: TELEGRAM BOT -->
            <div id="view-telegram" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Telegram Bot</h1>
                    <p class="text-sm text-slate-500">Receive real-time payment alerts and view stats on Telegram.</p>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm p-5 md:p-8 max-w-3xl">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-3 border-b pb-4">
                        <div>
                            <h3 class="font-bold text-base text-slate-800">Bot Configuration</h3>
                            <p class="text-xs text-slate-500">Add your own bot token and chat ID</p>
                        </div>
                        <span class="<?= ($existingTgToken && $existingTgChatId) ? 'bg-blue-100 text-blue-700 border-blue-200' : 'bg-slate-100 text-slate-500 border-slate-200' ?> border text-xs font-bold px-3 py-1 rounded-full">
                            <?= ($existingTgToken && $existingTgChatId) ? 'Connected' : 'Not Connected' ?>
                        </span>
                    </div>

                    <form id="telegramForm" onsubmit="saveTelegram(event)">
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Telegram Bot Token</label>
                            <input type="text" id="tgToken" value="<?= htmlspecialchars($existingTgToken) ?>" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="123456789:ABCdefGhIJKlmNoPQRsTUVwxyZ...">
                            <p class="text-[10px] text-slate-500 mt-1">Get this from @BotFather on Telegram.</p>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Your Chat ID (Owner ID)</label>
                            <input type="text" id="tgChatId" value="<?= htmlspecialchars($existingTgChatId) ?>" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="e.g. 123456789">
                            <p class="text-[10px] text-slate-500 mt-1">Start a chat with @userinfobot on Telegram to get your Chat ID.</p>
                        </div>

                        <div class="flex justify-end mt-6 border-t pt-4">
                            <button type="submit" id="saveTgBtn" class="bg-[#2563eb] text-white px-6 py-2 rounded-lg text-xs font-bold shadow hover:bg-blue-700 flex items-center gap-2">
                                Save Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Placeholder Views -->
            <div id="view-services" class="hidden"><h1 class="text-xl font-bold mb-4">My Services</h1><div class="bg-white p-6 rounded-xl border text-sm text-slate-500">Coming soon.</div></div>
            <div id="view-invoices" class="hidden"><h1 class="text-xl font-bold mb-4">Invoices</h1><div class="bg-white p-6 rounded-xl border text-sm text-slate-500">Coming soon.</div></div>
            <div id="view-support" class="hidden"><h1 class="text-xl font-bold mb-4">Support</h1><div class="bg-white p-6 rounded-xl border text-sm text-slate-500">Coming soon.</div></div>
            <div id="view-documentation" class="hidden"><h1 class="text-xl font-bold mb-4">Documentation</h1><div class="bg-white p-6 rounded-xl border text-sm text-slate-500">Coming soon.</div></div>
            <div id="view-status" class="hidden"><h1 class="text-xl font-bold mb-4">System Status</h1><div class="bg-white p-6 rounded-xl border text-sm text-slate-500">All systems operational.</div></div>
            <div id="view-profile" class="hidden"><h1 class="text-xl font-bold mb-4">Profile</h1><div class="bg-white p-6 rounded-xl border text-sm text-slate-500">Profile Settings.</div></div>
        </div>
    </main>

    <!-- Mobile Drawer Overlay -->
    <div id="drawer-overlay" class="fixed inset-0 bg-black/50 z-40 hidden opacity-0 lg:hidden" onclick="toggleMobileDrawer()"></div>

    <!-- Mobile Drawer -->
    <aside id="mobile-drawer" class="fixed inset-y-0 right-0 w-64 bg-[#0f172a] text-slate-300 flex flex-col h-full z-50 transform translate-x-full lg:hidden shadow-2xl">
        <div class="p-6 flex justify-between items-center border-b border-slate-800">
            <img src="assets/images/logo2.png" alt="FamGateway" class="h-8 object-contain">
            <button onclick="toggleMobileDrawer()" class="text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto py-4 no-scrollbar">
            <p class="text-[10px] font-bold text-slate-500 mb-2 px-3 tracking-wider uppercase">MAIN</p>
            <button onclick="switchView('dashboard', this); toggleMobileDrawer();" class="sidebar-link active flex items-center gap-3 px-3 py-2 rounded-lg transition hover:bg-slate-800 w-full text-left">Dashboard</button>
            <button onclick="switchView('transactions', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Transactions</button>
            <button onclick="switchView('payment-links', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Payment Links</button>
            <button onclick="switchView('api-keys', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">API Keys</button>
            <button onclick="switchView('webhooks', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Webhooks</button>
            <p class="text-[10px] font-bold text-slate-500 mt-6 mb-2 px-3 tracking-wider uppercase">SETTINGS</p>
            <button onclick="switchView('integrations', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Integrations</button>
            <button onclick="switchView('multi-accounts', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Multi-Accounts</button>
            <button onclick="switchView('telegram', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Telegram Bot</button>
            <button onclick="switchView('services', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">My Services</button>
            <button onclick="switchView('invoices', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Invoices</button>
            <button onclick="switchView('support', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Support Tickets</button>
            <button onclick="switchView('documentation', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">Documentation</button>
            <button onclick="switchView('status', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition w-full text-left">System Status</button>
        </nav>
        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full flex items-center justify-center gap-2 px-3 py-2 bg-slate-800 hover:bg-red-500 hover:text-white text-red-400 rounded-lg transition font-semibold text-sm">Logout</button>
        </div>
    </aside>

    <!-- API Key Modal -->
    <div id="apiModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-[100] p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative">
            <button onclick="closeApiModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 bg-slate-100 p-1 rounded-full"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            <h3 class="text-xl font-extrabold text-slate-800 mb-1">Generate API Key</h3>
            <p class="text-sm text-slate-500 mb-6">Please provide your details to generate the API key.</p>
            <form id="apiForm" onsubmit="generateApiKey(event)">
                <div class="mb-4"><label class="block text-xs font-bold text-slate-700 mb-1">Full Name</label><input type="text" id="fullName" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 text-sm focus:border-blue-500 outline-none transition" placeholder="e.g. Meet Parmar"></div>
                <div class="mb-4"><label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp Number</label><input type="tel" id="whatsapp" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 text-sm focus:border-blue-500 outline-none transition" placeholder="e.g. 9876543210"></div>
                <div class="mb-6"><label class="block text-xs font-bold text-slate-700 mb-1">Pin Code</label><input type="text" id="pincode" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 text-sm focus:border-blue-500 outline-none transition" placeholder="e.g. 382355"></div>
                <button type="submit" id="genBtn" class="w-full bg-[#2563eb] text-white py-3 rounded-lg font-bold shadow-lg hover:bg-blue-700 transition">Generate Key</button>
            </form>
            <div id="keyResult" class="hidden mt-6 bg-slate-50 p-4 rounded-xl border"><p class="text-xs font-bold text-emerald-600 mb-2 flex items-center gap-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> API Key Generated!</p><div class="bg-white p-3 rounded-lg font-mono text-sm break-all border" id="apiKeyText"></div><button onclick="copyKey()" class="mt-3 w-full bg-slate-800 text-white py-2 rounded-lg font-bold text-sm hover:bg-slate-900 transition">Copy API Key</button></div>
        </div>
    </div>

    <!-- MULTI-ACCOUNT MODAL -->
    <div id="accountModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-[100] p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative">
            <button onclick="closeAccountModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 bg-slate-100 p-1 rounded-full"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            <h3 class="text-xl font-extrabold text-slate-800 mb-4" id="accModalTitle">Add New Account</h3>
            <form id="accountForm" onsubmit="saveAccount(event)">
                <input type="hidden" id="accId" value="">
                <div class="mb-3"><label class="block text-xs font-bold text-slate-700 mb-1">Gmail ID</label><input type="email" id="accEmail" required class="w-full border rounded-lg px-3 py-2 text-sm focus:border-blue-500 outline-none" placeholder="name@gmail.com"></div>
                <div class="mb-3"><label class="block text-xs font-bold text-slate-700 mb-1">App Password</label><input type="password" id="accPassword" class="w-full border rounded-lg px-3 py-2 text-sm focus:border-blue-500 outline-none" placeholder="Leave blank to keep current"></div>
                <div class="mb-3"><label class="block text-xs font-bold text-slate-700 mb-1">UPI ID</label><input type="text" id="accUpi" required class="w-full border rounded-lg px-3 py-2 text-sm focus:border-blue-500 outline-none" placeholder="username@fam"></div>
                <div class="mb-3"><label class="block text-xs font-bold text-slate-700 mb-1">Merchant Name</label><input type="text" id="accMerchant" required class="w-full border rounded-lg px-3 py-2 text-sm focus:border-blue-500 outline-none" placeholder="Brand Name"></div>
                <div class="mb-4"><label class="block text-xs font-bold text-slate-700 mb-1">Set Priority</label><select id="accPriority" class="w-full border rounded-lg px-3 py-2 text-sm focus:border-blue-500 outline-none bg-white"><option value="1">1 (Primary)</option><option value="2">2 (Secondary)</option><option value="3">3 (Third)</option><option value="4">4 (Fourth)</option><option value="5">5 (Fifth)</option></select></div>
                <button type="submit" id="saveAccBtn" class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold shadow hover:bg-blue-700 transition">Save Account</button>
            </form>
        </div>
    </div>

    <!-- Toast -->
    <div id="customToast" class="fixed bottom-5 left-1/2 transform -translate-x-1/2 bg-slate-900 text-white px-6 py-3 rounded-xl shadow-2xl font-semibold text-sm transition-all duration-300 opacity-0 pointer-events-none z-[200] flex items-center gap-3">
        <svg id="toastIconSuccess" class="w-5 h-5 text-green-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        <svg id="toastIconError" class="w-5 h-5 text-red-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        <span id="toastMsg">Message</span>
    </div>

    <script>
        // 🔥 FIX: pass safe values with JSON_HEX flags
        const USER_API_KEY = <?= json_encode($userApiKey, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const MASKED_API_KEY = <?= json_encode($maskedKey, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const EXISTING_ACCOUNTS = <?= json_encode($safeAccounts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        // 🔥 FIX: escapeHtml helper for XSS-safe rendering
        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[c]));
        }

        // MOBILE DRAWER
        function toggleMobileDrawer() {
            const drawer = document.getElementById('mobile-drawer');
            const overlay = document.getElementById('drawer-overlay');

            if (drawer.classList.contains('open')) {
                drawer.classList.remove('open');
                overlay.classList.add('opacity-0');
                setTimeout(() => { overlay.classList.add('hidden'); }, 300);
            } else {
                drawer.classList.add('open');
                overlay.classList.remove('hidden');
                setTimeout(() => { overlay.classList.remove('opacity-0'); }, 10);
            }
        }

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
                toast.classList.classList && toast.classList.replace('bg-slate-900', 'bg-red-600');
            } else {
                iconE.classList.add('hidden'); iconS.classList.remove('hidden');
                toast.classList.replace('bg-red-600', 'bg-slate-900');
            }
            setTimeout(() => { toast.classList.remove('opacity-100'); toast.classList.add('opacity-0', 'pointer-events-none'); }, 3000);
        }

        const views = ['dashboard', 'transactions', 'payment-links', 'api-keys', 'webhooks', 'integrations', 'multi-accounts', 'telegram', 'services', 'invoices', 'profile', 'support', 'documentation', 'status'];

        function switchView(viewName, btnElement = null) {
            views.forEach(v => { const el = document.getElementById('view-' + v); if(el) el.classList.add('hidden'); });
            const targetView = document.getElementById('view-' + viewName);
            if(targetView) targetView.classList.remove('hidden');

            const titles = {
                'dashboard': 'Dashboard',
                'transactions': 'Transactions',
                'payment-links': 'Payment Links',
                'api-keys': 'API Keys',
                'webhooks': 'Webhooks',
                'integrations': 'Integrations',
                'multi-accounts': 'Multi-Accounts',
                'telegram': 'Telegram Bot',
                'services': 'My Services',
                'invoices': 'Invoices',
                'profile': 'Profile',
                'support': 'Support Tickets',
                'documentation': 'Documentation',
                'status': 'System Status'
            };
            document.getElementById('pageTitle').innerText = titles[viewName] || 'Dashboard';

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
                } else { showToast(result.error || 'Error generating key', 'error'); }
            } catch(err) { showToast('Network error', 'error'); } finally { btn.innerText = 'Generate Key'; btn.disabled = false; }
        }

        function copyKey() { navigator.clipboard.writeText(document.getElementById('apiKeyText').innerText); showToast('API Key copied!'); }

        function copyApiKey() {
            if(!USER_API_KEY) return showToast('No API key to copy', 'error');
            navigator.clipboard.writeText(USER_API_KEY);
            showToast('API Key copied to clipboard!');
        }

        function toggleApiKey() {
            const el = document.getElementById('apiKeyDisplay');
            if(!USER_API_KEY) return showToast('Generate an API key first', 'error');

            if(el.innerText.includes('•')) {
                el.innerText = USER_API_KEY;
                el.classList.add('bg-yellow-100');
            } else {
                el.innerText = MASKED_API_KEY;
                el.classList.remove('bg-yellow-100');
            }
        }

        async function rollKey() {
            if(!confirm('Are you sure? The old API key will stop working immediately.')) return;
            try {
                const res = await fetch('/api/generate_key.php', { method: 'POST' });
                const result = await res.json();
                if(result.ok) { showToast('New API Key Generated!'); setTimeout(() => window.location.reload(), 1500); }
                else { showToast(result.error || 'Failed to roll key', 'error'); }
            } catch(e) { showToast('Network error', 'error'); }
        }

        async function saveIntegration(e) {
            e.preventDefault();
            const btn = document.getElementById('saveIntBtn');
            btn.innerText = 'Saving...'; btn.disabled = true;
            const data = {
                gmail: document.getElementById('gmail').value,
                // 🔥 FIX: strip spaces before sending
                app_password: document.getElementById('app_password').value.replace(/\s+/g, ''),
                upi_id: document.getElementById('upi_id').value,
                merchant_name: document.getElementById('merchant_name').value
            };
            try {
                const res = await fetch('/api/connect.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
                const result = await res.json();
                if(result.ok) { showToast('Settings saved successfully!'); setTimeout(() => window.location.reload(), 1000); }
                else { showToast(result.error || 'Failed to save', 'error'); }
            } catch(e) { showToast('Network error', 'error'); } finally { btn.innerText = 'Verify & Connect'; btn.disabled = false; }
        }

        async function saveTelegram(e) {
            e.preventDefault();
            const btn = document.getElementById('saveTgBtn');
            btn.innerText = 'Saving...'; btn.disabled = true;
            const data = {
                telegram_bot_token: document.getElementById('tgToken').value.trim(),
                telegram_chat_id: document.getElementById('tgChatId').value.trim()
            };
            try {
                const res = await fetch('/api/save_telegram.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
                const result = await res.json();
                if(result.ok) { showToast('Telegram Bot saved successfully!'); setTimeout(() => window.location.reload(), 1000); }
                else { showToast(result.error || 'Failed to save', 'error'); }
            } catch(e) { showToast('Network error', 'error'); } finally { btn.innerText = 'Save Configuration'; btn.disabled = false; }
        }

        async function generateLink() {
            const amount = document.getElementById('linkAmount').value;
            if(!amount || amount <= 0) return showToast('Please enter a valid amount', 'error');
            if(!USER_API_KEY) return showToast('Please generate an API Key first!', 'error');

            try {
                const res = await fetch('api.php?action=create_order', {
                    method: 'POST', headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ amount: amount, api_key: USER_API_KEY })
                });

                const textResponse = await res.text();
                let data;
                try { data = JSON.parse(textResponse); }
                catch (err) { alert("PHP Error Output: \n" + textResponse); return showToast('Server Error', 'error'); }

                if(data.success) {
                    document.getElementById('generatedLinkText').innerText = window.location.origin + '/checkout.php?order_id=' + data.order_id;
                    document.getElementById('linkResultBox').classList.remove('hidden');
                    showToast('Payment link generated!');
                } else { showToast(data.error || 'Failed to generate link', 'error'); }
            } catch(e) {
                console.error(e);
                showToast('Network error', 'error');
            }
        }

        function copyGeneratedLink() {
            navigator.clipboard.writeText(document.getElementById('generatedLinkText').innerText);
            showToast('Payment link copied!');
        }

        async function saveWebhook(e) {
            e.preventDefault();
            const btn = document.getElementById('saveWebhookBtn');
            btn.innerText = 'Saving...'; btn.disabled = true;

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

                if(result.ok) {
                    showToast('Webhook saved successfully!');
                    if (result.secret) {
                        document.getElementById('webhookSecret').value = result.secret;
                    }
                    document.getElementById('testWebhookBtn').disabled = false;
                    document.getElementById('testWebhookBtn').classList.remove('opacity-50', 'cursor-not-allowed');

                    const badge = document.getElementById('webhookStatusBadge');
                    badge.className = 'bg-emerald-100 text-emerald-700 border-emerald-200 border text-xs font-bold px-3 py-1 rounded-full';
                    badge.innerText = 'Active';
                } else {
                    showToast(result.error || 'Failed to save webhook', 'error');
                }
            } catch(err) {
                showToast('Network error', 'error');
            } finally {
                btn.innerText = 'Save Webhook'; btn.disabled = false;
            }
        }

        async function testWebhook() {
            const btn = document.getElementById('testWebhookBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = 'Sending...'; btn.disabled = true;

            try {
                const res = await fetch('/api/test_webhook.php', { method: 'POST' });
                const data = await res.json();

                if (data.ok) {
                    showToast(`Webhook delivered! (HTTP ${data.status})`);
                } else {
                    showToast(`Failed: ${data.error || 'Unknown error'}`, 'error');
                }
            } catch (e) {
                showToast('Network error while testing webhook', 'error');
            } finally {
                btn.innerHTML = originalText; btn.disabled = false;
            }
        }

        // 🔥 MULTI-ACCOUNT LIST — XSS-safe version
        function renderAccounts() {
            const container = document.getElementById('accountsList');
            if(!container) return;
            container.innerHTML = '';

            const validAccounts = Object.entries(EXISTING_ACCOUNTS).filter(([id, acc]) => acc.upi && acc.email);

            if (validAccounts.length === 0) {
                container.innerHTML = `<div class="bg-white p-6 text-center rounded-xl border text-slate-500">No accounts added yet. Click "+ Add Account" to add your first account.</div>`;
                return;
            }

            validAccounts.sort((a, b) => (a[1].priority || 99) - (b[1].priority || 99));

            validAccounts.forEach(([id, acc]) => {
                // 🔥 FIX: escape everything
                const merchant = escapeHtml(acc.merchant || 'No Name');
                const email    = escapeHtml(acc.email);
                const upi      = escapeHtml(acc.upi);
                const count    = parseInt(acc.payment_count || 0, 10);
                const priority = parseInt(acc.priority || 99, 10);
                const safeId   = escapeHtml(id);

                const priorityOptions = `
                    <option value="1" ${priority == 1 ? 'selected' : ''}>1 (Primary)</option>
                    <option value="2" ${priority == 2 ? 'selected' : ''}>2 (Secondary)</option>
                    <option value="3" ${priority == 3 ? 'selected' : ''}>3 (Third)</option>
                    <option value="4" ${priority == 4 ? 'selected' : ''}>4 (Fourth)</option>
                    <option value="5" ${priority == 5 ? 'selected' : ''}>5 (Fifth)</option>
                `;

                const html = `
                    <div class="bg-white p-4 rounded-xl border ${priority == 1 ? 'border-emerald-500 shadow-sm' : 'border-slate-200'} flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <h4 class="font-bold text-slate-800">${merchant}</h4>
                                ${priority == 1 ? '<span class="bg-emerald-100 text-emerald-700 text-[9px] font-bold px-2 py-0.5 rounded">PRIMARY</span>' : ''}
                            </div>
                            <p class="text-xs text-slate-500">${email}</p>
                            <div class="mt-2 text-sm font-mono text-slate-700 bg-slate-50 inline-block px-2 py-1 rounded border">${upi}</div>
                        </div>
                        <div class="text-left md:text-center px-4">
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Payments</p>
                            <p class="text-sm font-bold text-slate-700">${count} / 8</p>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap md:flex-nowrap">
                            <select onchange="updatePriority('${safeId}', this.value)" class="border rounded-lg px-2 py-1.5 text-xs font-semibold focus:border-blue-500 outline-none bg-white">
                                ${priorityOptions}
                            </select>
                            <button onclick="editAccount('${safeId}')" class="text-blue-600 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg text-xs font-bold transition">Edit</button>
                            ${priority != 1 ? `<button onclick="deleteAccount('${safeId}')" class="text-red-600 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg text-xs font-bold transition">Delete</button>` : ''}
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', html);
            });
        }

        async function updatePriority(id, newPriority) {
            const acc = EXISTING_ACCOUNTS[id];
            if (!acc) return;
            const data = { acc_id: id, email: acc.email, password: '', upi: acc.upi, merchant: acc.merchant, priority: newPriority };
            try {
                const res = await fetch('/api/save_account.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(data) });
                const result = await res.json();
                if(result.ok) { showToast('Priority updated!'); setTimeout(() => window.location.reload(), 800); }
                else { alert(result.error || 'Failed to update'); }
            } catch(err) { alert('Network error'); }
        }

        function openAccountModal() {
            document.getElementById('accountForm').reset();
            document.getElementById('accId').value = '';
            document.getElementById('accModalTitle').innerText = 'Add New Account';
            document.getElementById('accPassword').required = true;
            document.getElementById('accPassword').placeholder = 'xxxx xxxx xxxx xxxx';
            document.getElementById('accountModal').classList.remove('hidden');
            document.getElementById('accountModal').classList.add('flex');
        }

        function editAccount(id) {
            const acc = EXISTING_ACCOUNTS[id];
            if (!acc) return;
            document.getElementById('accId').value = id;
            document.getElementById('accEmail').value = acc.email || '';
            document.getElementById('accPassword').value = '';
            document.getElementById('accPassword').required = false;
            document.getElementById('accPassword').placeholder = 'Leave blank to keep current';
            document.getElementById('accUpi').value = acc.upi || '';
            document.getElementById('accMerchant').value = acc.merchant || '';
            document.getElementById('accPriority').value = acc.priority || 1;
            document.getElementById('accModalTitle').innerText = 'Edit Account';
            document.getElementById('accountModal').classList.remove('hidden');
            document.getElementById('accountModal').classList.add('flex');
        }

        function closeAccountModal() {
            document.getElementById('accountModal').classList.add('hidden');
            document.getElementById('accountModal').classList.remove('flex');
        }

        async function saveAccount(e) {
            e.preventDefault();
            const btn = document.getElementById('saveAccBtn');
            btn.innerText = 'Saving...'; btn.disabled = true;

            let accId = document.getElementById('accId').value;
            if (!accId) accId = 'acc_' + Date.now();

            const data = {
                acc_id: accId,
                email: document.getElementById('accEmail').value.trim(),
                // 🔥 FIX: strip spaces in app password
                password: document.getElementById('accPassword').value.replace(/\s+/g, ''),
                upi: document.getElementById('accUpi').value.trim(),
                merchant: document.getElementById('accMerchant').value.trim(),
                priority: document.getElementById('accPriority').value
            };

            if(!data.email || !data.upi || !data.merchant) {
                alert('All fields are required!');
                btn.innerText = 'Save Account'; btn.disabled = false;
                return;
            }

            try {
                const res = await fetch('/api/save_account.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(data) });
                const textResponse = await res.text();
                let result;
                try { result = JSON.parse(textResponse); }
                catch (err) { alert("PHP Error Output: \n" + textResponse); btn.innerText = 'Save Account'; btn.disabled = false; return; }

                if(result.ok) { showToast('Account saved!'); setTimeout(() => window.location.reload(), 1000); }
                else { alert(result.error || 'Failed to save'); }
            } catch(err) { alert('Network error'); } finally { btn.innerText = 'Save Account'; btn.disabled = false; }
        }

        async function deleteAccount(id) {
            if(!confirm('Are you sure you want to delete this account?')) return;
            try {
                const res = await fetch('/api/delete_account.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ acc_id: id }) });
                const result = await res.json();
                if(result.ok) { showToast('Account deleted!'); setTimeout(() => window.location.reload(), 1000); }
                else { alert(result.error || 'Failed to delete'); }
            } catch(err) { alert('Network error'); }
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderAccounts();
        });
    </script>
</body>
</html>
