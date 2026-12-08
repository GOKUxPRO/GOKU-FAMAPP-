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
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Hide scrollbar for Chrome, Safari and Opera */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        /* Hide scrollbar for IE, Edge and Firefox */
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* Mobile Drawer */
        #mobile-drawer { transition: transform 0.3s ease-in-out; }
        #mobile-drawer.open { transform: translateX(0); }
        #drawer-overlay { transition: opacity 0.3s ease-in-out; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">

    <!-- 🔥 DESKTOP SIDEBAR (Left) -->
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
            <a href="#" onclick="switchView('profile', this)" class="sidebar-link flex items-center gap-3 px-3 py-2 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Profile
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full flex items-center justify-center gap-2 px-3 py-2 bg-slate-800 hover:bg-red-500 hover:text-white text-red-400 rounded-lg transition font-semibold text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                Logout
            </button>
        </div>
    </aside>

    <!-- 🔥 MOBILE DRAWER (Right) -->
    <div id="drawer-overlay" class="fixed inset-0 bg-black/50 z-40 hidden opacity-0 lg:hidden" onclick="toggleMobileDrawer()"></div>
    <aside id="mobile-drawer" class="fixed inset-y-0 right-0 w-64 bg-[#0f172a] text-slate-300 flex flex-col h-full z-50 transform translate-x-full lg:hidden shadow-2xl">
        <div class="p-6 flex justify-between items-center border-b border-slate-800">
            <img src="assets/images/logo.png" alt="FamGateway" class="h-8 object-contain">
            <button onclick="toggleMobileDrawer()" class="text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto py-4 no-scrollbar">
            <!-- Mobile Menu Items (Same as desktop, click triggers switchView and closes drawer) -->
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

    <!-- 🔥 MAIN CONTENT -->
    <main class="flex-1 h-full overflow-y-auto relative flex flex-col min-w-0">
        
        <!-- Top Header -->
        <header class="bg-white border-b px-4 md:px-8 py-4 flex justify-between items-center sticky top-0 z-30">
            <div class="flex items-center gap-4">
                <!-- Hamburger (Mobile) -->
                <button onclick="toggleMobileDrawer()" class="lg:hidden text-slate-500 hover:text-slate-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <h2 class="text-lg md:text-xl font-bold text-slate-800" id="pageTitle">Dashboard</h2>
            </div>
            
            <div class="flex items-center gap-3 md:gap-4">
                <button onclick="openApiModal()" class="bg-[#2563eb] text-white px-3 md:px-4 py-2 rounded-lg font-bold text-xs md:text-sm shadow-md hover:bg-blue-700 transition hidden sm:block">Get API Key</button>
                <div class="relative group cursor-pointer">
                    <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user['name'] ?? 'User').'&background=0f172a&color=fff') ?>" class="w-8 h-8 md:w-9 md:h-9 rounded-full border border-slate-200 object-cover">
                </div>
            </div>
        </header>

        <div class="p-4 md:p-8 flex-1">
            
            <!-- 🔥 VIEW 1: DASHBOARD -->
            <div id="view-dashboard">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Good evening, <?= explode(' ', $user['name'] ?? 'User')[0] ?> 👋</h1>
                        <p class="text-sm text-slate-500">Here's what's happening with your API today.</p>
                    </div>
                    <div class="flex gap-2">
                        <div class="bg-white border px-3 py-1.5 rounded-full text-xs font-semibold text-slate-600 flex items-center gap-2 shadow-sm">
                            MID: <?= $merchantId ?>
                            <svg class="w-3 h-3 text-slate-400 cursor-pointer hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" onclick="navigator.clipboard.writeText('<?= $merchantId ?>'); showToast('MID Copied!')"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        </div>
                        <div class="bg-orange-50 border border-orange-200 px-3 py-1.5 rounded-full text-xs font-bold text-orange-600 flex items-center gap-1 shadow-sm">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <?= $existingGmail ? 'IMAP Sync Healthy' : 'IMAP Not Configured' ?>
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

                <!-- Quick Setup Guide -->
                <div class="bg-white rounded-2xl border p-5 md:p-6 shadow-sm mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-base md:text-lg text-slate-800">Quick Setup Guide</h3>
                        <button class="text-slate-400 hover:text-slate-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                    </div>
                    <p class="text-xs text-slate-500 mb-4">Step-by-step video tutorials: Paytm for Business multi-gateway, FamGateway setup, and Telegram bot integration.</p>
                    
                    <div class="flex flex-col md:flex-row gap-4 bg-slate-50 p-4 rounded-xl border">
                        <!-- Video Thumbnail (Mock) -->
                        <div class="w-full md:w-48 h-32 bg-slate-800 rounded-lg flex items-center justify-center relative cursor-pointer overflow-hidden shrink-0">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent"></div>
                            <p class="absolute top-2 left-2 text-[9px] font-bold text-white bg-black/50 px-2 py-0.5 rounded">Video 1/3: Paytm for Business integration</p>
                            <div class="w-10 h-10 bg-red-600 rounded-full flex items-center justify-center text-white z-10 shadow-lg hover:scale-110 transition"><svg class="w-5 h-5 ml-1" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4l12 6-12 6z"></path></svg></div>
                        </div>
                        <!-- Steps -->
                        <div class="flex-1 bg-white p-4 rounded-lg border shadow-sm">
                            <h4 class="font-bold text-sm mb-2">Next Steps</h4>
                            <ul class="space-y-2 text-xs text-slate-600">
                                <li class="flex items-center gap-2"><svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Connect your FamPay Gmail or Paytm</li>
                                <li class="flex items-center gap-2"><svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Create your API Keys</li>
                                <li class="flex items-center gap-2"><svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Setup Webhooks for instant updates</li>
                                <li class="flex items-center gap-2"><svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Explore API Documentation</li>
                                <li class="flex items-center gap-2"><svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Start accepting payments</li>
                            </ul>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <button onclick="switchView('integrations')" class="bg-blue-600 text-white px-3 py-1.5 rounded text-xs font-bold hover:bg-blue-700 transition">Configure IMAP</button>
                                <button class="bg-white border text-slate-700 px-3 py-1.5 rounded text-xs font-bold hover:bg-slate-50 transition">Gateways</button>
                                <button class="bg-white border text-slate-700 px-3 py-1.5 rounded text-xs font-bold hover:bg-slate-50 transition">Read Documentation</button>
                            </div>
                        </div>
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
                    <!-- Mock Graph Area -->
                    <div class="h-48 w-full border-b border-l border-slate-200 relative flex items-end">
                        <!-- Dotted Line Mock -->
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
                            <h3 class="font-bold text-base md:text-lg text-slate-800 flex items-center gap-2"><svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg> Recent Transactions</h3>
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
                                                <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mb-3">
                                                    <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                                </div>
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

            <!-- 🔥 VIEW 2: TRANSACTIONS -->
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
                        <!-- CSS Pie Chart Mock -->
                        <div class="w-16 h-16 rounded-full border-4 border-blue-500 flex items-center justify-center"></div>
                    </div>
                </div>

                <!-- Status Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-white p-4 rounded-xl border shadow-sm">
                        <p class="text-[11px] font-bold text-slate-500 flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-yellow-400"></span> Pending <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></p>
                        <h3 class="text-2xl font-bold mt-1"><?= $pending ?></h3>
                        <p class="text-[10px] text-slate-400 mt-1">Awaiting customer payment</p>
                    </div>
                    <div class="bg-white p-4 rounded-xl border shadow-sm">
                        <p class="text-[11px] font-bold text-slate-500 flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-slate-400"></span> Expired <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></p>
                        <h3 class="text-2xl font-bold mt-1"><?= $expired ?></h3>
                        <p class="text-[10px] text-slate-400 mt-1">Payment link timed out</p>
                    </div>
                    <div class="bg-white p-4 rounded-xl border shadow-sm">
                        <p class="text-[11px] font-bold text-slate-500 flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-red-400"></span> Failed <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></p>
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
                    <div class="p-4 flex flex-col sm:flex-row gap-3">
                        <select class="border rounded-lg px-3 py-2 text-sm font-medium text-slate-600 bg-white outline-none"><option>All Time</option></select>
                        <select class="border rounded-lg px-3 py-2 text-sm font-medium text-slate-600 bg-white outline-none"><option>25 items</option></select>
                        <div class="relative flex-1">
                            <svg class="w-4 h-4 absolute left-3 top-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            <input type="text" placeholder="Search in Order ID..." class="w-full border rounded-lg pl-9 pr-3 py-2 text-sm outline-none focus:border-blue-500">
                        </div>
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
                                                <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mb-3">
                                                    <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                                </div>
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

            <!-- 🔥 VIEW 3: PAYMENT LINKS -->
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
                                    <th class="p-3 font-bold">Expires</th>
                                    <th class="p-3 font-bold">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="6" class="p-8 text-center text-slate-400">
                                        <p class="text-sm font-semibold text-slate-600">No payment links generated yet</p>
                                        <p class="text-xs mt-1">Create your custom payment link above to get started</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 🔥 VIEW 4: API KEYS (Exact Match to Screenshot) -->
            <div id="view-api-keys" class="hidden">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">API Keys</h1>
                        <p class="text-sm text-slate-500">Manage secret API credentials for your backend integrations.</p>
                    </div>
                    <button class="border bg-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm flex items-center gap-2 hover:bg-slate-50 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg> API Documentation
                    </button>
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-blue-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <div>
                            <p class="text-sm font-bold text-blue-800">Authenticate all API requests with header Authorization: Bearer &lt;KEY&gt;.</p>
                            <p class="text-xs text-blue-600 mt-1 flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg> 99 Reset Chances Left</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm mb-6 p-5 md:p-6 relative overflow-hidden">
                    <!-- Background shape -->
                    <div class="absolute -right-10 -bottom-10 opacity-5">
                        <svg class="w-48 h-48" fill="currentColor" viewBox="0 0 24 24"><path d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                    </div>
                    
                    <div class="relative z-10">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                <h3 class="font-bold text-lg text-slate-800">Default Key</h3>
                                <span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active</span>
                            </div>
                            <div class="flex items-center gap-3 text-xs text-slate-500 font-medium">
                                <span class="flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> 0 requests</span>
                                <span class="flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Never used</span>
                                <span class="flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg> Created <?= date('M d, Y') ?></span>
                            </div>
                        </div>
                        
                        <div class="flex gap-2 mb-4">
                            <button onclick="showToast('Key revealed for 5 seconds!')" class="border border-slate-200 text-slate-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-slate-50 flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg> Reveal</button>
                            <button onclick="copyApiKey()" class="border border-slate-200 text-slate-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-slate-50 flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg> Copy</button>
                            <button onclick="rollKey()" class="border border-red-200 text-red-600 px-3 py-1.5 rounded text-xs font-semibold hover:bg-red-50 flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg> Roll Key</button>
                        </div>

                        <div class="bg-slate-50 border rounded-lg p-3 flex items-center justify-between">
                            <span class="font-mono text-sm text-slate-600 tracking-widest" id="apiKeyDisplay">
                                fam_••••••••••••••••••••••••••••••••8d04
                            </span>
                            <span class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded">Server Secret</span>
                        </div>
                    </div>
                </div>

                <!-- API Traffic Chart (Mock) -->
                <div class="bg-white rounded-2xl border p-5 md:p-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                        <div>
                            <h3 class="font-bold text-base md:text-lg text-slate-800 flex items-center gap-2"><svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg> API Request Traffic</h3>
                            <p class="text-xs text-slate-500 mt-1">Daily order creation and transaction verification volume.</p>
                        </div>
                        <div class="flex gap-2 bg-slate-100 p-1 rounded-lg">
                            <button class="bg-white shadow-sm px-3 py-1 rounded text-xs font-bold text-blue-600">7 Days</button>
                            <button class="px-3 py-1 rounded text-xs font-bold text-slate-500 hover:text-slate-700">14 Days</button>
                            <button class="px-3 py-1 rounded text-xs font-bold text-slate-500 hover:text-slate-700">30 Days</button>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-3 gap-3 mb-6">
                        <div class="border p-3 rounded-lg bg-slate-50">
                            <p class="text-[10px] font-bold text-slate-500 uppercase">Period Requests</p>
                            <p class="text-xl font-extrabold text-slate-800 mt-1">0</p>
                        </div>
                        <div class="border p-3 rounded-lg bg-slate-50">
                            <p class="text-[10px] font-bold text-slate-500 uppercase">Daily Average</p>
                            <p class="text-xl font-extrabold text-blue-600 mt-1">0.0</p>
                        </div>
                        <div class="border p-3 rounded-lg bg-slate-50">
                            <p class="text-[10px] font-bold text-slate-500 uppercase">Peak Day Volume</p>
                            <p class="text-xl font-extrabold text-slate-800 mt-1">0</p>
                        </div>
                    </div>

                    <div class="h-40 w-full border-b border-l border-slate-200 relative flex items-end">
                        <div class="w-full flex justify-between px-2 pb-2 text-[10px] text-slate-400">
                            <span>Dec 02</span><span>Dec 03</span><span>Dec 04</span><span>Dec 05</span><span>Dec 06</span><span>Dec 07</span><span>Dec 08</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🔥 VIEW 5: INTEGRATIONS -->
            <div id="view-integrations" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Integrations</h1>
                    <p class="text-sm text-slate-500">Connect your FamPay Gmail to automate real-time UPI payment verification.</p>
                </div>

                <div class="flex gap-4 border-b mb-6 text-sm font-semibold text-slate-500 overflow-x-auto no-scrollbar">
                    <button class="text-blue-600 border-b-2 border-blue-600 pb-2 flex items-center gap-2 whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg> Gmail & FamPay</button>
                    <button class="hover:text-slate-800 pb-2 flex items-center gap-2 whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg> Setup Instructions</button>
                </div>

                <div class="bg-white rounded-2xl border shadow-sm p-5 md:p-8 max-w-3xl">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-3">
                        <div>
                            <h3 class="font-bold text-base text-slate-800">Automated Payment Verification</h3>
                            <p class="text-xs text-slate-500">Reads FamPay transaction alert emails via IMAP</p>
                        </div>
                        <span class="bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg> Connected
                        </span>
                    </div>

                    <form id="connectForm" onsubmit="saveIntegration(event)">
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">FamPay-linked Gmail Address</label>
                            <div class="relative">
                                <svg class="w-4 h-4 absolute left-3 top-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <input type="email" id="gmail" required value="<?= htmlspecialchars($existingGmail) ?>" class="w-full border rounded-lg pl-10 pr-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="yourname@gmail.com">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">FamPay UPI ID</label>
                            <div class="relative">
                                <svg class="w-4 h-4 absolute left-3 top-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                <input type="text" id="upi_id" required value="<?= htmlspecialchars($existingUpi) ?>" class="w-full border rounded-lg pl-10 pr-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="username@fam">
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1 text-right">Must end with @fam or @yes.fam</p>
                        </div>

                        <div class="mb-4">
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-slate-700">Google App Password (16-digit)</label>
                                <a href="https://myaccount.google.com/apppasswords" target="_blank" class="text-[10px] font-bold text-blue-600 hover:underline flex items-center gap-1">Generate <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg></a>
                            </div>
                            <div class="relative">
                                <svg class="w-4 h-4 absolute left-3 top-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <input type="password" id="app_password" class="w-full border rounded-lg pl-10 pr-10 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="xxxx xxxx xxxx xxxx">
                                <button type="button" class="absolute right-3 top-2 text-slate-400 hover:text-slate-600"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg></button>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1">Requires <a href="#" class="underline">IMAP enabled</a> in Gmail. Stored with AES-256 encryption.</p>
                        </div>
                        
                        <input type="hidden" id="merchant_name" value="<?= htmlspecialchars($existingMerchant) ?>">

                        <div class="flex flex-col sm:flex-row justify-between items-center gap-3 mt-6 border-t pt-4">
                            <button type="button" class="border border-red-200 text-red-500 px-4 py-2 rounded-lg text-xs font-bold hover:bg-red-50 flex items-center gap-2 w-full sm:w-auto justify-center">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg> Disconnect
                            </button>
                            <button type="submit" id="saveIntBtn" class="bg-[#2563eb] text-white px-6 py-2 rounded-lg text-xs font-bold shadow hover:bg-blue-700 flex items-center gap-2 w-full sm:w-auto justify-center">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg> Update Connection
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 🔥 VIEW 6: PROFILE -->
            <div id="view-profile" class="hidden">
                <div class="mb-6">
                    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Profile Settings</h1>
                    <p class="text-sm text-slate-500">Manage your account details and custom brand QR avatar.</p>
                </div>

                <div class="flex gap-4 border-b mb-6 text-sm font-semibold text-slate-500 overflow-x-auto no-scrollbar">
                    <button class="text-blue-600 border-b-2 border-blue-600 pb-2 flex items-center gap-2 whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg> General</button>
                    <button class="hover:text-slate-800 pb-2 flex items-center gap-2 whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg> Branding</button>
                    <button class="hover:text-slate-800 pb-2 flex items-center gap-2 whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg> Security</button>
                    <button class="hover:text-slate-800 pb-2 flex items-center gap-2 whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg> Notifications</button>
                    <button class="hover:text-slate-800 pb-2 flex items-center gap-2 whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg> Social</button>
                </div>

                <div class="space-y-6 max-w-3xl">
                    <!-- Personal Details -->
                    <div class="bg-white rounded-2xl border shadow-sm p-5 md:p-6">
                        <div class="flex justify-between items-center mb-4 border-b pb-4">
                            <div>
                                <h3 class="font-bold text-base text-slate-800 flex items-center gap-2"><svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg> Personal Details</h3>
                                <p class="text-xs text-slate-500 mt-1">Update your personal information and contact details.</p>
                            </div>
                            <button class="border px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-slate-50 transition">Edit Details</button>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-8 text-sm">
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-slate-500">Merchant ID</span>
                                <span class="font-semibold text-slate-800"><?= $merchantId ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-slate-500">Full Name</span>
                                <span class="font-semibold text-slate-800"><?= htmlspecialchars($profile['name'] ?? $user['name'] ?? 'Not provided') ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-slate-500">Phone Number</span>
                                <span class="font-semibold text-slate-800"><?= htmlspecialchars($profile['whatsapp'] ?? 'Not provided') ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-slate-500">Support / Contact</span>
                                <span class="font-semibold text-slate-400 italic">Not provided</span>
                            </div>
                            <div class="flex justify-between md:col-span-2">
                                <span class="text-slate-500">Address</span>
                                <span class="font-semibold text-slate-800 text-right"><?= htmlspecialchars($profile['pincode'] ?? 'Not provided') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Email Address -->
                    <div class="bg-white rounded-2xl border shadow-sm p-5 md:p-6">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                            <div>
                                <h3 class="font-bold text-base text-slate-800 flex items-center gap-2"><svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg> Email Address</h3>
                                <p class="text-xs text-slate-500 mt-1">Manage the email address associated with your account.</p>
                            </div>
                            <div class="flex flex-col md:flex-row items-start md:items-center gap-4 w-full md:w-auto">
                                <div class="text-sm">
                                    <span class="text-[10px] text-slate-400 block">Current Email</span>
                                    <span class="font-semibold text-slate-800"><?= htmlspecialchars($user['email'] ?? '') ?></span>
                                </div>
                                <button class="border px-4 py-2 rounded-lg text-xs font-bold hover:bg-slate-50 transition w-full md:w-auto">Change Email</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Placeholders for tabs not fully built but present in sidebar -->
            <div id="view-webhooks" class="hidden"><div class="p-10 text-center text-slate-500">Webhooks Management coming soon.</div></div>
            
        </div>
    </main>

    <!-- 🔥 GET API KEY MODAL -->
    <div id="apiModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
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
    <div id="customToast" class="fixed bottom-5 left-1/2 transform -translate-x-1/2 bg-slate-900 text-white px-6 py-3 rounded-xl shadow-2xl font-semibold text-sm transition-all duration-300 opacity-0 pointer-events-none z-[100] flex items-center gap-3">
        <svg id="toastIconSuccess" class="w-5 h-5 text-green-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        <svg id="toastIconError" class="w-5 h-5 text-red-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        <span id="toastMsg">Message</span>
    </div>

    <script>
        const USER_API_KEY = <?= json_encode($userApiKey) ?>;

        // Drawer Logic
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

        // Toast Logic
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
            const targetView = document.getElementById('view-' + viewName);
            if(targetView) targetView.classList.remove('hidden');
            
            const titles = { 
                'dashboard': 'Dashboard', 
                'transactions': 'Transactions', 
                'payment-links': 'Payment Links', 
                'api-keys': 'API Keys', 
                'integrations': 'Integrations', 
                'webhooks': 'Webhooks', 
                'profile': 'Profile Settings' 
            };
            document.getElementById('pageTitle').innerText = titles[viewName] || 'Dashboard';

            // Update Sidebar Active State (Both Desktop & Mobile)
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

        // Modal Logic
        function openApiModal() { document.getElementById('apiModal').classList.remove('hidden'); document.getElementById('apiModal').classList.add('flex'); }
        function closeApiModal() { document.getElementById('apiModal').classList.add('hidden'); document.getElementById('apiModal').classList.remove('flex'); }

        // API Generation Logic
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

        // Integration Save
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
                btn.innerText = 'Update Connection'; btn.disabled = false;
            }
        }

        // Payment Link Generation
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
                    document.getElementById('generatedLinkText').innerText = window.location.origin + '/checkout.php?order_id=' + data.order_id;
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
            const text = document.getElementById('generatedLinkText').innerText;
            navigator.clipboard.writeText(text);
            showToast('Payment link copied!');
        }
        
        function copyApiKey() {
            const text = document.getElementById('apiKeyDisplay').innerText; // Just for mock visual
            navigator.clipboard.writeText(USER_API_KEY); // Copy real key
            showToast('API Key copied!');
        }
        
        function rollKey() {
            if(confirm('Are you sure you want to roll the API key? The old one will stop working immediately.')) {
                showToast('Rolling key...', 'success');
                // Logic to call regenerate API
            }
        }
    </script>
</body>
</html>
