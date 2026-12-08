<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$user = require_auth();
$uid = $user['uid'];

// Fetch User Settings & API Key
$userData = $database->getReference('users/' . $uid)->getValue() ?: [];
$userApiKey = $userData['api_key'] ?? '';
$settings = $userData['settings'] ?? [];
$profile = $userData['profile'] ?? [];

$existingGmail = $settings['gmail'] ?? ($userData['email'] ?? '');
$existingUpi = $settings['upi_id'] ?? ($userData['upi_id'] ?? '');
$existingMerchant = $settings['merchant_name'] ?? ($userData['merchant_name'] ?? 'GOKUxFAMAAP');
$isImapConnected = !empty($existingGmail) && !empty($settings['app_password']);

// Fetch Orders & Stats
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

    <!-- 🔥 DESKTOP SIDEBAR -->
    <aside class="w-64 bg-[#0f172a] text-slate-300 flex-col h-full hidden lg:flex shrink-0">
        <div class="p-6 flex items-center border-b border-slate-800">
            <img src="assets/images/logo.png" alt="FamGateway" class="h-8 object-contain">
        </div>
        
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto py-4 no-scrollbar">
            <p class="text-[10px] font-bold text-slate-500 mb-2 px-3 tracking-wider uppercase">MAIN</p>
            <a href="#" onclick="switchView('dashboard', this)" class="sidebar-link active flex items-center gap-3 px-3 py-2 rounded-lg transition hover:bg-slate-800">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>
            <a href="#" onclick="switchView('transactions', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Transactions
            </a>
            <a href="#" onclick="switchView('payment-links', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                Payment Links
            </a>
            <a href="#" onclick="switchView('api-keys', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                API Keys
            </a>
            <a href="#" onclick="switchView('webhooks', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                Webhooks
            </a>
            
            <p class="text-[10px] font-bold text-slate-500 mt-6 mb-2 px-3 tracking-wider uppercase">SETTINGS</p>
            <a href="#" onclick="switchView('integrations', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Integrations
            </a>
            <a href="#" onclick="switchView('multi-accounts', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Multi-Accounts
            </a>
            <a href="#" onclick="switchView('addons', this)" class="sidebar-link flex items-center justify-between px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <div class="flex items-center gap-3">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    Addons
                </div>
                <span class="bg-[#8b5cf6] text-white text-[9px] font-bold px-1.5 py-0.5 rounded">PRO</span>
            </a>
            <a href="#" onclick="switchView('services', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path></svg>
                My Services
            </a>
            <a href="#" onclick="switchView('invoices', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Invoices
            </a>
            <a href="#" onclick="switchView('profile', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Profile
            </a>
            <a href="#" onclick="switchView('support', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Support Tickets
            </a>
            <a href="#" onclick="switchView('documentation', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                Documentation
            </a>
            <a href="#" onclick="switchView('status', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                System Status
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full flex items-center justify-center gap-2 px-3 py-2 bg-slate-800 hover:bg-red-500 hover:text-white text-red-400 rounded-lg transition font-semibold text-sm">
                Logout
            </button>
        </div>
    </aside>

    <!-- 🔥 MAIN CONTENT -->
    <main class="flex-1 h-full overflow-y-auto relative flex flex-col min-w-0">
        
        <!-- Top Header -->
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
            
            <!-- 🔥 VIEW: DASHBOARD -->
            <div id="view-dashboard">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Good evening, <?= explode(' ', $user['name'] ?? 'User')[0] ?> 👋</h1>
                        <p class="text-sm text-slate-500">Here's what's happening with your API today.</p>
                    </div>
                    <div class="flex gap-2">
                        <div class="bg-white border px-3 py-1.5 rounded-full text-xs font-semibold text-slate-600 flex items-center gap-2 shadow-sm">
                            MID: <?= $merchantId ?>
                        </div>
                        <div class="<?= $isImapConnected ? 'bg-emerald-50 border-emerald-200 text-emerald-600' : 'bg-orange-50 border-orange-200 text-orange-600' ?> border px-3 py-1.5 rounded-full text-xs font-bold flex items-center gap-1 shadow-sm">
                            <?= $isImapConnected ? 'IMAP Sync Healthy' : 'IMAP Not Configured' ?>
                        </div>
                    </div>
                </div>

                <!-- Stats Grid -->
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

                <!-- Activity Chart (Mock) -->
                <div class="bg-white rounded-2xl border p-5 md:p-6 shadow-sm mb-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                        <div>
                            <h3 class="font-bold text-base md:text-lg text-slate-800 flex items-center gap-2"><svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg> Activity — Last 7 Days</h3>
                            <p class="text-xs text-slate-500 mt-1">API requests and revenue over time</p>
                        </div>
                        <div class="flex gap-2 bg-slate-100 p-1 rounded-lg">
                            <button class="bg-white shadow-sm px-3 py-1 rounded text-xs font-bold text-blue-600">7D</button>
                            <button class="px-3 py-1 rounded text-xs font-bold text-slate-500 hover:text-slate-700">15D</button>
                            <button class="px-3 py-1 rounded text-xs font-bold text-slate-500 hover:text-slate-700">30D</button>
                        </div>
                    </div>
                    <div class="h-48 w-full border-b border-l border-slate-200 relative flex items-end">
                        <div class="absolute top-1/2 left-0 w-full border-t border-dashed border-blue-400"></div>
                        <div class="w-full flex justify-between px-2 pb-2 text-[10px] text-slate-400">
                            <span>Dec 02</span><span>Dec 03</span><span>Dec 04</span><span>Dec 05</span><span>Dec 06</span><span>Dec 07</span><span>Dec 08</span>
                        </div>
                    </div>
                </div>

                <!-- Recent Transactions -->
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
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b">
                                    <th class="p-4 font-bold">Order ID</th>
                                    <th class="p-4 font-bold">Bank RRN</th>
                                    <th class="p-4 font-bold">Customer detail</th>
                                    <th class="p-4 font-bold">Created on</th>
                                    <th class="p-4 font-bold">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($userOrders)): ?>
                                    <tr>
                                        <td colspan="5" class="p-12 text-center text-slate-400">
                                            <div class="flex flex-col items-center justify-center">
                                                <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mb-3"><svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg></div>
                                                <p class="font-bold text-slate-600 text-sm">No transactions yet</p>
                                                <p class="text-xs mt-1">Create your first payment link to get started</p>
                                            </div>
                                        </td>
                                    </tr>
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

            <!-- 🔥 VIEW: TRANSACTIONS -->
            <div id="view-transactions" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Transactions</h1>
                    <p class="text-sm text-slate-500">View and manage all your payments.</p>
                </div>

                <!-- Top Cards -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
                    <div class="bg-white p-5 rounded-2xl border shadow-sm lg:col-span-2 flex flex-col justify-between">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs font-bold text-slate-500 tracking-wider flex items-center gap-1">Collected Amount (All Time) <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></p>
                                <h3 class="text-3xl font-extrabold text-emerald-500 mt-2">₹<?= number_format($totalRevenue, 2) ?></h3>
                                <p class="text-xs text-slate-500 mt-1">from <?= $successful ?> captured payments</p>
                            </div>
                        </div>
                        <div class="bg-blue-50 text-blue-700 text-xs p-2 rounded-lg mt-4 flex items-center gap-2 border border-blue-100">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            100% of payments are settled instantly to your bank account with 0% fee.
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

                <!-- Status Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-white p-4 rounded-xl border shadow-sm">
                        <p class="text-[11px] font-bold text-slate-500 flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-yellow-400"></span> Pending</p>
                        <h3 class="text-2xl font-bold mt-1"><?= $pending ?></h3>
                        <p class="text-[10px] text-slate-400 mt-1">Awaiting customer payment</p>
                    </div>
                    <div class="bg-white p-4 rounded-xl border shadow-sm">
                        <p class="text-[11px] font-bold text-slate-500 flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-slate-400"></span> Expired</p>
                        <h3 class="text-2xl font-bold mt-1"><?= $expired ?></h3>
                        <p class="text-[10px] text-slate-400 mt-1">Payment link timed out</p>
                    </div>
                    <div class="bg-white p-4 rounded-xl border shadow-sm">
                        <p class="text-[11px] font-bold text-slate-500 flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-red-400"></span> Failed</p>
                        <h3 class="text-2xl font-bold mt-1">0</h3>
                        <p class="text-[10px] text-slate-400 mt-1">Transaction declined</p>
                    </div>
                </div>

                <!-- Table Area -->
                <div class="bg-white rounded-2xl border shadow-sm overflow-hidden mb-6">
                    <div class="p-4 border-b flex gap-4 text-sm font-semibold text-slate-500 overflow-x-auto no-scrollbar">
                        <button class="text-blue-600 border-b-2 border-blue-600 pb-2 whitespace-nowrap">All</button>
                        <button class="hover:text-slate-800 pb-2 whitespace-nowrap">Created</button>
                        <button class="hover:text-slate-800 pb-2 whitespace-nowrap">Captured</button>
                        <button class="hover:text-slate-800 pb-2 whitespace-nowrap">Expired</button>
                        <button class="hover:text-slate-800 pb-2 whitespace-nowrap">Failed</button>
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
                                    <tr>
                                        <td colspan="5" class="p-12 text-center text-slate-400">
                                            <div class="flex flex-col items-center justify-center">
                                                <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mb-3"><svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg></div>
                                                <p class="font-bold text-slate-600 text-sm">No transactions found</p>
                                                <p class="text-xs mt-1">No payments match your current search and filters.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($userOrders as $oid => $o): ?>
                                        <tr class="border-b hover:bg-slate-50 transition text-sm">
                                            <td class="p-4 font-mono text-slate-700"><?= htmlspecialchars($oid) ?></td>
                                            <td class="p-4 font-bold text-slate-800">₹<?= number_format((float)($o['amount'] ?? 0), 2) ?></td>
                                            <td class="p-4 text-slate-500 font-mono text-xs"><?= !empty($o['utr']) ? htmlspecialchars($o['utr']) : '--' ?></td>
                                            <td class="p-4">
                                                <?php $st = $o['status'] ?? 'pending'; $bg = $st === 'paid' ? 'bg-green-100 text-green-700' : ($st === 'expired' ? 'bg-slate-100 text-slate-700' : 'bg-yellow-100 text-yellow-700'); ?>
                                                <span class="px-2 py-1 rounded text-[10px] uppercase font-bold <?= $bg ?>"><?= $st ?></span>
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

            <!-- 🔥 VIEW: PAYMENT LINKS -->
            <div id="view-payment-links" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Payment Links</h1>
                    <p class="text-sm text-slate-500">Create and manage checkout URLs to share with your customers.</p>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm mb-6 p-5 md:p-6">
                    <h3 class="font-bold text-sm text-slate-800 mb-1 flex items-center gap-2"><svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg> Generate Payment Link</h3>
                    <p class="text-xs text-slate-500 mb-4">Create an instant checkout link with auto-generated ID to share with your customers.</p>
                    
                    <div class="flex flex-col md:flex-row gap-3 items-end">
                        <div class="w-full md:w-1/4">
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-slate-500 font-bold">₹</span>
                                <input type="number" id="linkAmount" placeholder="Amount (e.g. 4)" class="w-full border rounded-lg pl-7 pr-3 py-2 text-sm outline-none focus:border-blue-500 font-medium">
                            </div>
                        </div>
                        <div class="w-full md:w-1/3">
                            <input type="text" placeholder="Customer Name (Optional)" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 font-medium">
                        </div>
                        <div class="w-full md:w-1/4">
                            <select class="w-full border rounded-lg px-3 py-2 text-sm outline-none font-medium bg-white"><option>1 Day</option><option>10 Mins</option><option>30 Mins</option></select>
                        </div>
                        <button onclick="generateLink()" class="w-full md:w-auto bg-[#2563eb] text-white px-6 py-2 rounded-lg font-bold text-sm shadow-md hover:bg-blue-700 flex items-center justify-center gap-2 transition shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg> Generate
                        </button>
                    </div>
                    <!-- Link Result Box -->
                    <div id="linkResultBox" class="hidden mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg flex flex-col sm:flex-row justify-between items-center gap-3">
                        <p class="text-xs font-bold text-blue-800 break-all" id="generatedLinkText"></p>
                        <button onclick="copyGeneratedLink()" class="bg-blue-600 text-white px-4 py-1.5 rounded text-xs font-bold hover:bg-blue-700 shrink-0">Copy Link</button>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm p-5 md:p-6">
                    <h3 class="font-bold text-sm text-slate-800 mb-1 flex items-center gap-2"><svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg> My Payment Links</h3>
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
                                    <tr>
                                        <td colspan="5" class="p-8 text-center text-slate-400">
                                            <p class="text-sm font-semibold text-slate-600">No payment links generated yet</p>
                                            <p class="text-xs mt-1">Create your custom payment link above to get started</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($userOrders as $oid => $o): ?>
                                    <tr class="border-b text-sm hover:bg-slate-50">
                                        <td class="p-3">
                                            <span class="font-mono text-slate-800 font-medium"><?= htmlspecialchars($oid) ?></span>
                                            <span class="block text-[10px] text-slate-400">/pay/<?= htmlspecialchars($oid) ?></span>
                                        </td>
                                        <td class="p-3 font-bold text-slate-800">₹<?= number_format((float)($o['amount'] ?? 0), 2) ?></td>
                                        <td class="p-3">
                                            <?php $st = $o['status'] ?? 'pending'; $bg = $st === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($st === 'expired' ? 'bg-slate-100 text-slate-700' : 'bg-yellow-100 text-yellow-700'); ?>
                                            <span class="px-2 py-1 rounded text-[10px] uppercase font-bold <?= $bg ?>"><?= $st ?></span>
                                        </td>
                                        <td class="p-3 text-slate-500 text-xs"><?= date('M d, Y h:i A', $o['created_at'] ?? time()) ?></td>
                                        <td class="p-3">
                                            <button onclick="navigator.clipboard.writeText('<?= 'https://'.$_SERVER['HTTP_HOST'].'/checkout.php?order_id='.$oid ?>'); showToast('Link Copied!')" class="text-blue-600 hover:bg-blue-50 p-1.5 rounded transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg></button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 🔥 VIEW: API KEYS -->
            <div id="view-api-keys" class="hidden">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">API Keys</h1>
                        <p class="text-sm text-slate-500">Manage secret API credentials for your backend integrations.</p>
                    </div>
                    <button class="border bg-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm flex items-center gap-2 hover:bg-slate-50 transition">
                        API Documentation
                    </button>
                </div>

                <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 flex items-start gap-3">
                    <svg class="w-5 h-5 text-red-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <div>
                        <p class="text-sm font-bold text-red-800">Action Required: You must connect your FamPay Gmail App Password before you can view or use your API keys.</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm mb-6 p-5 md:p-6">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-lg text-slate-800">Default Key</h3>
                            <span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active</span>
                        </div>
                        <div class="text-xs text-slate-500">
                            Created <?= date('M d, Y') ?>
                        </div>
                    </div>
                    
                    <div class="flex gap-2 mb-4">
                        <button onclick="toggleApiKey()" class="border border-slate-200 text-slate-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-slate-50 flex items-center gap-1">Reveal</button>
                        <button onclick="copyApiKey()" class="border border-slate-200 text-slate-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-slate-50 flex items-center gap-1">Copy</button>
                        <button onclick="rollKey()" class="border border-red-200 text-red-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-red-50 flex items-center gap-1">Roll Key</button>
                    </div>

                    <div class="bg-slate-50 border rounded-lg p-3 flex items-center justify-between">
                        <span class="font-mono text-sm text-slate-600 tracking-widest" id="apiKeyDisplay" data-key="<?= htmlspecialchars($userApiKey) ?>">
                            <?= $userApiKey ? 'fam_••••••••••••••••••••••••••••••••' . substr($userApiKey, -4) : 'Not generated yet' ?>
                        </span>
                        <span class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded">Server Secret</span>
                    </div>
                </div>
            </div>

            <!-- 🔥 VIEW: WEBHOOKS -->
            <div id="view-webhooks" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Webhooks</h1>
                    <p class="text-sm text-slate-500">Receive real-time HTTP POST notifications whenever customer payments succeed.</p>
                </div>

                <div class="flex gap-4 border-b mb-6 text-sm font-semibold text-slate-500">
                    <button class="text-blue-600 border-b-2 border-blue-600 pb-2 flex items-center gap-2">Endpoints <span class="bg-slate-100 text-slate-500 px-2 rounded-full text-xs">0</span></button>
                    <button class="hover:text-slate-800 pb-2 flex items-center gap-2">Delivery Logs <span class="bg-slate-100 text-slate-500 px-2 rounded-full text-xs">0</span></button>
                </div>

                <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 flex items-start gap-3">
                    <svg class="w-5 h-5 text-red-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <div>
                        <p class="text-sm font-bold text-red-800">Action Required: You must connect your FamPay Gmail App Password before you can configure webhooks.</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm p-12 text-center text-slate-400">
                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                    </div>
                    <p class="font-bold text-slate-700">No webhook endpoints configured</p>
                    <p class="text-xs mt-1 max-w-sm mx-auto">Add your destination URL (e.g., your backend API, Telegram bot, or billing service) to receive instant notifications when customer payments succeed.</p>
                    <button class="mt-4 bg-blue-600 text-white px-4 py-2 rounded text-sm font-bold hover:bg-blue-700 transition">Add Your First Endpoint</button>
                </div>
            </div>

            <!-- 🔥 VIEW: INTEGRATIONS -->
            <div id="view-integrations" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Integrations</h1>
                    <p class="text-sm text-slate-500">Connect your FamPay Gmail to automate real-time UPI payment verification.</p>
                </div>

                <div class="flex gap-4 border-b mb-6 text-sm font-semibold text-slate-500">
                    <button class="text-blue-600 border-b-2 border-blue-600 pb-2">Gmail & FamPay</button>
                    <button class="hover:text-slate-800 pb-2">Setup Instructions</button>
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
                            <p class="text-[10px] text-slate-400 mt-1 text-right">Must end with @fam or @yes.fam</p>
                        </div>

                        <div class="mb-4">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-slate-700">Google App Password (16-digit)</label>
                            </div>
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

            <!-- 🔥 VIEW: MULTI-ACCOUNTS (Placeholders for missing tabs) -->
            <div id="view-multi-accounts" class="hidden">
                <h1 class="text-xl font-bold mb-4">Multi-Accounts</h1>
                <div class="bg-white p-6 rounded-xl border">Manage multiple accounts here (Coming soon).</div>
            </div>
            <div id="view-addons" class="hidden"><h1 class="text-xl font-bold mb-4">Addons</h1><div class="bg-white p-6 rounded-xl border">Addons (Coming soon).</div></div>
            <div id="view-services" class="hidden"><h1 class="text-xl font-bold mb-4">My Services</h1><div class="bg-white p-6 rounded-xl border">Services (Coming soon).</div></div>
            <div id="view-invoices" class="hidden"><h1 class="text-xl font-bold mb-4">Invoices</h1><div class="bg-white p-6 rounded-xl border">Invoices (Coming soon).</div></div>
            <div id="view-support" class="hidden"><h1 class="text-xl font-bold mb-4">Support</h1><div class="bg-white p-6 rounded-xl border">Support (Coming soon).</div></div>
            <div id="view-documentation" class="hidden"><h1 class="text-xl font-bold mb-4">Documentation</h1><div class="bg-white p-6 rounded-xl border">Docs (Coming soon).</div></div>
            <div id="view-status" class="hidden"><h1 class="text-xl font-bold mb-4">System Status</h1><div class="bg-white p-6 rounded-xl border">All systems operational.</div></div>

            <!-- 🔥 VIEW: PROFILE -->
            <div id="view-profile" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Profile Settings</h1>
                    <p class="text-sm text-slate-500">Manage your account details.</p>
                </div>
                <div class="bg-white rounded-2xl border shadow-sm p-6 max-w-2xl">
                    <div class="flex items-center gap-4 mb-6 border-b pb-6">
                        <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name=User') ?>" class="w-16 h-16 rounded-full border object-cover">
                        <div>
                            <h2 class="text-lg font-bold text-slate-800"><?= htmlspecialchars($user['name'] ?? 'User') ?></h2>
                            <p class="text-sm text-slate-500"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                            <span class="inline-block mt-2 bg-blue-100 text-blue-700 text-xs font-bold px-2 py-0.5 rounded">MID: <?= $merchantId ?></span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- 🔥 MOBILE DRAWER -->
    <div id="drawer-overlay" class="fixed inset-0 bg-black/50 z-40 hidden opacity-0 lg:hidden" onclick="toggleMobileDrawer()"></div>
    <aside id="mobile-drawer" class="fixed inset-y-0 right-0 w-64 bg-[#0f172a] text-slate-300 flex flex-col h-full z-50 transform translate-x-full lg:hidden shadow-2xl">
        <div class="p-6 flex justify-between items-center border-b border-slate-800">
            <img src="assets/images/logo.png" alt="FamGateway" class="h-8 object-contain">
            <button onclick="toggleMobileDrawer()" class="text-slate-400 hover:text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
        </div>
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto py-4 no-scrollbar">
            <p class="text-[10px] font-bold text-slate-500 mb-2 px-3 tracking-wider uppercase">MAIN</p>
            <a href="#" onclick="switchView('dashboard', this); toggleMobileDrawer();" class="sidebar-link active flex items-center gap-3 px-3 py-2 rounded-lg transition hover:bg-slate-800">Dashboard</a>
            <a href="#" onclick="switchView('transactions', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Transactions</a>
            <a href="#" onclick="switchView('payment-links', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Payment Links</a>
            <a href="#" onclick="switchView('api-keys', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">API Keys</a>
            <a href="#" onclick="switchView('webhooks', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Webhooks</a>
            <p class="text-[10px] font-bold text-slate-500 mt-6 mb-2 px-3 tracking-wider uppercase">SETTINGS</p>
            <a href="#" onclick="switchView('integrations', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Integrations</a>
            <a href="#" onclick="switchView('profile', this); toggleMobileDrawer();" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">Profile</a>
        </nav>
        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full flex items-center justify-center gap-2 px-3 py-2 bg-slate-800 hover:bg-red-500 hover:text-white text-red-400 rounded-lg transition font-semibold text-sm">Logout</button>
        </div>
    </aside>

    <!-- 🔥 GET API KEY MODAL -->
    <div id="apiModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-[100] p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative">
            <button onclick="closeApiModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 bg-slate-100 p-1 rounded-full"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            <h3 class="text-xl font-extrabold text-slate-800 mb-1">Generate API Key</h3>
            <p class="text-sm text-slate-500 mb-6">Please provide your details to generate the API key.</p>
            
            <form id="apiForm" onsubmit="generateApiKey(event)">
                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Full Name</label>
                    <input type="text" id="fullName" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 text-sm focus:border-blue-500 outline-none transition" placeholder="e.g. Meet Parmar">
                </div>
                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp Number</label>
                    <input type="tel" id="whatsapp" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 text-sm focus:border-blue-500 outline-none transition" placeholder="e.g. 9876543210">
                </div>
                <div class="mb-6">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pin Code</label>
                    <input type="text" id="pincode" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 text-sm focus:border-blue-500 outline-none transition" placeholder="e.g. 382355">
                </div>
                <button type="submit" id="genBtn" class="w-full bg-[#2563eb] text-white py-3 rounded-lg font-bold shadow-lg hover:bg-blue-700 transition">Generate Key</button>
            </form>

            <div id="keyResult" class="hidden mt-6 bg-slate-50 p-4 rounded-xl border">
                <p class="text-xs font-bold text-emerald-600 mb-2 flex items-center gap-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> API Key Generated!</p>
                <div class="bg-white p-3 rounded-lg font-mono text-sm break-all border" id="apiKeyText"></div>
                <button onclick="copyKey()" class="mt-3 w-full bg-slate-800 text-white py-2 rounded-lg font-bold text-sm hover:bg-slate-900 transition">Copy API Key</button>
            </div>
        </div>
    </div>

    <!-- 🔥 CUSTOM TOAST -->
    <div id="customToast" class="fixed bottom-5 left-1/2 transform -translate-x-1/2 bg-slate-900 text-white px-6 py-3 rounded-xl shadow-2xl font-semibold text-sm transition-all duration-300 opacity-0 pointer-events-none z-[200] flex items-center gap-3">
        <svg id="toastIconSuccess" class="w-5 h-5 text-green-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        <svg id="toastIconError" class="w-5 h-5 text-red-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        <span id="toastMsg">Message</span>
    </div>

    <script>
        const USER_API_KEY = <?= json_encode($userApiKey) ?>;

        // Drawer
        function toggleMobileDrawer() {
            const drawer = document.getElementById('mobile-drawer');
            const overlay = document.getElementById('drawer-overlay');
            if(drawer.classList.contains('translate-x-full')) {
                drawer.classList.remove('translate-x-full');
                drawer.classList.add('translate-x-0');
                overlay.classList.remove('hidden');
                setTimeout(() => overlay.classList.remove('opacity-0'), 10);
            } else {
                drawer.classList.add('translate-x-full');
                drawer.classList.remove('translate-x-0');
                overlay.classList.add('opacity-0');
                setTimeout(() => overlay.classList.add('hidden'), 300);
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
                toast.classList.replace('bg-slate-900', 'bg-red-600');
            } else {
                iconE.classList.add('hidden'); iconS.classList.remove('hidden');
                toast.classList.replace('bg-red-600', 'bg-slate-900');
            }
            setTimeout(() => { toast.classList.remove('opacity-100'); toast.classList.add('opacity-0', 'pointer-events-none'); }, 3000);
        }

        const views = ['dashboard', 'transactions', 'payment-links', 'api-keys', 'webhooks', 'integrations', 'multi-accounts', 'addons', 'services', 'invoices', 'profile', 'support', 'documentation', 'status'];
        
        function switchView(viewName, btnElement = null) {
            views.forEach(v => { const el = document.getElementById('view-' + v); if(el) el.classList.add('hidden'); });
            const targetView = document.getElementById('view-' + viewName);
            if(targetView) targetView.classList.remove('hidden');
            
            const titles = { 'dashboard': 'Dashboard', 'transactions': 'Transactions', 'payment-links': 'Payment Links', 'api-keys': 'API Keys', 'webhooks': 'Webhooks', 'integrations': 'Integrations', 'multi-accounts': 'Multi-Accounts', 'addons': 'Addons', 'services': 'My Services', 'invoices': 'Invoices', 'profile': 'Profile', 'support': 'Support Tickets', 'documentation': 'Documentation', 'status': 'System Status' };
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

        // API Key Logic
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
            const realKey = el.getAttribute('data-key');
            if(!realKey) return showToast('Generate an API key first', 'error');
            
            if(el.innerText.includes('••••')) {
                el.innerText = realKey;
                el.classList.add('bg-yellow-100');
            } else {
                el.innerText = 'fam_••••••••••••••••••••••••••••••••' + realKey.slice(-4);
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

        // Save Integration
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
                if(result.ok) { showToast('Settings saved successfully!'); } else { showToast(result.error || 'Failed to save', 'error'); }
            } catch(e) { showToast('Network error', 'error'); } finally { btn.innerText = 'Verify & Connect'; btn.disabled = false; }
        }

        // Generate Link
        async function generateLink() {
            const amount = document.getElementById('linkAmount').value;
            if(!amount || amount <= 0) return showToast('Please enter a valid amount', 'error');
            if(!USER_API_KEY) return showToast('Please generate an API Key first!', 'error');

            try {
                const res = await fetch('api.php?action=create_order', { 
                    method: 'POST', headers: {'Content-Type': 'application/json'}, 
                    body: JSON.stringify({ amount: amount, api_key: USER_API_KEY })
                });
                const data = await res.json();
                if(data.success) {
                    document.getElementById('generatedLinkText').innerText = window.location.origin + '/checkout.php?order_id=' + data.order_id;
                    document.getElementById('linkResultBox').classList.remove('hidden');
                    showToast('Payment link generated!');
                } else { showToast(data.error || 'Failed to generate link', 'error'); }
            } catch(e) { showToast('Network error', 'error'); }
        }

        function copyGeneratedLink() {
            navigator.clipboard.writeText(document.getElementById('generatedLinkText').innerText);
            showToast('Payment link copied!');
        }
    </script>
</body>
</html>
