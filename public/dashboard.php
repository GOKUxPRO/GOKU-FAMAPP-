<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$user = require_auth();
$uid = $user['uid'];

// Fetch API Key for layout
$userData = $database->getReference('users/' . $uid)->getValue() ?: [];
$userApiKey = $userData['api_key'] ?? '';
$maskedKey = empty($userApiKey) ? 'Not generated yet' : 'gk_••••••••••••••••••••••••••••••••' . substr($userApiKey, -3);

// 🔥 Routing Logic
$page = $_GET['page'] ?? 'home';
$allowed_pages = ['home', 'transactions', 'payment-links', 'api-keys', 'webhooks', 'integrations', 'multi-accounts', 'services', 'invoices', 'profile', 'support', 'documentation', 'status'];

if (!in_array($page, $allowed_pages)) {
    $page = 'home'; // Default fallback
}

$pageTitles = [
    'home' => 'Dashboard', 'transactions' => 'Transactions', 'payment-links' => 'Payment Links',
    'api-keys' => 'API Keys', 'webhooks' => 'Webhooks', 'integrations' => 'Integrations',
    'multi-accounts' => 'Multi-Accounts', 'services' => 'My Services', 'invoices' => 'Invoices',
    'profile' => 'Profile', 'support' => 'Support', 'documentation' => 'Documentation', 'status' => 'System Status'
];
$currentTitle = $pageTitles[$page];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $currentTitle ?> - FamGateway</title>
    
    <!-- FAVICON -->
    <link rel="icon" type="image/png" href="assets/images/G.png?v=4">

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
            <img src="assets/images/logo.png" alt="FamGateway" class="h-8 object-contain">
        </div>
        
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto py-4 no-scrollbar">
            <p class="text-[10px] font-bold text-slate-500 mb-2 px-3 tracking-wider uppercase">MAIN</p>
            
            <a href="dashboard.php?page=home" class="sidebar-link <?= $page == 'home' ? 'active' : 'hover:bg-slate-800' ?> flex items-center gap-3 px-3 py-2 rounded-lg transition w-full text-left">Dashboard</a>
            <a href="dashboard.php?page=transactions" class="sidebar-link <?= $page == 'transactions' ? 'active' : 'hover:bg-slate-800' ?> flex items-center gap-3 px-3 py-2 rounded-lg transition w-full text-left">Transactions</a>
            <a href="dashboard.php?page=payment-links" class="sidebar-link <?= $page == 'payment-links' ? 'active' : 'hover:bg-slate-800' ?> flex items-center gap-3 px-3 py-2 rounded-lg transition w-full text-left">Payment Links</a>
            <a href="dashboard.php?page=api-keys" class="sidebar-link <?= $page == 'api-keys' ? 'active' : 'hover:bg-slate-800' ?> flex items-center gap-3 px-3 py-2 rounded-lg transition w-full text-left">API Keys</a>
            <a href="dashboard.php?page=webhooks" class="sidebar-link <?= $page == 'webhooks' ? 'active' : 'hover:bg-slate-800' ?> flex items-center gap-3 px-3 py-2 rounded-lg transition w-full text-left">Webhooks</a>
            
            <p class="text-[10px] font-bold text-slate-500 mt-6 mb-2 px-3 tracking-wider uppercase">SETTINGS</p>
            <a href="dashboard.php?page=integrations" class="sidebar-link <?= $page == 'integrations' ? 'active' : 'hover:bg-slate-800' ?> flex items-center gap-3 px-3 py-2 rounded-lg transition w-full text-left">Integrations</a>
            <a href="dashboard.php?page=multi-accounts" class="sidebar-link <?= $page == 'multi-accounts' ? 'active' : 'hover:bg-slate-800' ?> flex items-center gap-3 px-3 py-2 rounded-lg transition w-full text-left">Multi-Accounts</a>
            <a href="dashboard.php?page=profile" class="sidebar-link <?= $page == 'profile' ? 'active' : 'hover:bg-slate-800' ?> flex items-center gap-3 px-3 py-2 rounded-lg transition w-full text-left">Profile</a>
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
                <h2 class="text-lg md:text-xl font-bold text-slate-800"><?= $currentTitle ?></h2>
            </div>
            
            <div class="flex items-center gap-3 md:gap-4">
                <button onclick="openApiModal()" class="bg-[#2563eb] text-white px-3 md:px-4 py-2 rounded-lg font-bold text-xs md:text-sm shadow-md hover:bg-blue-700 transition hidden sm:block">Get API Key</button>
                <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user['name'] ?? 'User').'&background=0f172a&color=fff') ?>" class="w-8 h-8 md:w-9 md:h-9 rounded-full border border-slate-200 object-cover">
            </div>
        </header>

        <div class="p-4 md:p-8 flex-1">
            <!-- 🔥 Dynamic Content Included Here -->
            <?php 
                // If the file exists in views folder, include it
                if (file_exists(__DIR__ . '/views/' . $page . '.php')) {
                    include __DIR__ . '/views/' . $page . '.php';
                } else {
                    echo "<div class='bg-white p-6 rounded-xl border text-sm text-slate-500'>Page coming soon.</div>";
                }
            ?>
        </div>
    </main>

    <!-- Mobile Drawer (Same as before but with <a> tags) -->
    <div id="drawer-overlay" class="fixed inset-0 bg-black/50 z-40 hidden opacity-0 lg:hidden" onclick="toggleMobileDrawer()"></div>
    <aside id="mobile-drawer" class="fixed inset-y-0 right-0 w-64 bg-[#0f172a] text-slate-300 flex flex-col h-full z-50 transform translate-x-full lg:hidden shadow-2xl">
        <div class="p-6 flex justify-between items-center border-b border-slate-800">
            <img src="assets/images/logo.png" alt="FamGateway" class="h-8 object-contain">
            <button onclick="toggleMobileDrawer()" class="text-slate-400 hover:text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
        </div>
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto py-4 no-scrollbar">
            <a href="dashboard.php?page=home" class="block px-3 py-2 rounded-lg hover:bg-slate-800">Dashboard</a>
            <a href="dashboard.php?page=transactions" class="block px-3 py-2 rounded-lg hover:bg-slate-800">Transactions</a>
            <a href="dashboard.php?page=payment-links" class="block px-3 py-2 rounded-lg hover:bg-slate-800">Payment Links</a>
            <a href="dashboard.php?page=api-keys" class="block px-3 py-2 rounded-lg hover:bg-slate-800">API Keys</a>
            <a href="dashboard.php?page=webhooks" class="block px-3 py-2 rounded-lg hover:bg-slate-800">Webhooks</a>
            <a href="dashboard.php?page=integrations" class="block px-3 py-2 rounded-lg hover:bg-slate-800">Integrations</a>
        </nav>
        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full flex items-center justify-center gap-2 px-3 py-2 bg-slate-800 hover:bg-red-500 text-red-400 rounded-lg transition font-semibold text-sm">Logout</button>
        </div>
    </aside>

    <!-- Scripts -->
    <script>
        const USER_API_KEY = <?= json_encode($userApiKey) ?>;
        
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

        function logout() { fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/'); }
        function openApiModal() { alert("API Modal Opens Here"); } // Ahiya tamaru modal logic aavshe
    </script>
</body>
</html>
