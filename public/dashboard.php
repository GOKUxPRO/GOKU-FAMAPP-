<?php
// 🔥 FIX: Login Session ne 30 divas sudhi save rakhva mate
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(2592000, '/', '', false, true);

require_once __DIR__ . '/../src/auth.php';
$user = require_auth();

// Fetch API Key
$uid = $user['uid'];
$url = rtrim(FIREBASE_DB_URL, '/') . '/users/' . rawurlencode($uid) . '.json';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$userData = json_decode(curl_exec($ch), true);
curl_close($ch);
$apiKey = $userData['api_key'] ?? '';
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
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">

    <!-- 🔥 SIDEBAR -->
    <aside class="w-64 bg-[#0f172a] text-slate-300 flex flex-col h-full hidden md:flex">
        <div class="p-6 border-b border-slate-800 flex items-center justify-center">
            <img src="assets/images/logo.png" alt="FamGateway" class="h-8 object-contain">
        </div>
        
        <nav class="flex-1 px-4 space-y-1 overflow-y-auto mt-4">
            <p class="text-xs font-bold text-slate-500 mb-2 px-3">MAIN</p>
            
            <a href="#" onclick="showSection('dashboard')" id="link-dashboard" class="sidebar-link flex items-center gap-3 px-3 py-2.5 bg-blue-600 text-white rounded-lg font-semibold transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>
            
            <a href="#" onclick="showSection('transactions')" id="link-transactions" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Transactions
            </a>
            
            <a href="#" onclick="showSection('payment-links')" id="link-payment-links" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                Payment Links
            </a>
            
            <a href="#" onclick="showSection('api-keys')" id="link-api-keys" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                API Keys
            </a>
            
            <a href="#" onclick="showSection('webhooks')" id="link-webhooks" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                Webhooks
            </a>
            
            <p class="text-xs font-bold text-slate-500 mt-6 mb-2 px-3">SETTINGS</p>
            <a href="#" onclick="showSection('integrations')" id="link-integrations" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Integrations
            </a>
            <a href="#" onclick="showSection('profile')" id="link-profile" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Profile
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <button onclick="logout()" class="w-full flex items-center gap-3 px-3 py-2 text-red-400 hover:text-red-300 font-semibold transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                Logout
            </button>
        </div>
    </aside>

    <!-- 🔥 MAIN CONTENT AREA -->
    <main class="flex-1 h-full overflow-y-auto relative">
        <!-- Topbar -->
        <header class="bg-white border-b px-8 py-4 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-bold text-slate-800" id="page-title">Dashboard</h2>
            <div class="flex items-center gap-4">
                <button onclick="openApiModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-md hover:bg-blue-700 transition">Get API Key</button>
                <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name=User') ?>" class="w-9 h-9 rounded-full border border-slate-200">
            </div>
        </header>

        <div class="p-8 max-w-6xl mx-auto">

            <!-- 🔥 1. DASHBOARD SECTION -->
            <div id="section-dashboard" class="content-section block">
                <h1 class="text-2xl font-bold text-slate-800 mb-1">Good morning, <?= explode(' ', $user['name'] ?? 'User')[0] ?> 👋</h1>
                <p class="text-slate-500 mb-6">Here's what's happening with your API today.</p>

                <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded-xl flex items-center justify-between mb-6">
                    <div class="flex items-center gap-2 text-sm font-semibold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        IMAP Not Configured. Please connect your Gmail to start verifying payments.
                    </div>
                    <button onclick="showSection('integrations')" class="bg-white text-yellow-800 border border-yellow-300 px-4 py-1.5 rounded-lg text-sm font-bold shadow-sm hover:bg-yellow-100">Configure</button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <p class="text-xs font-bold text-slate-500 mb-2 uppercase">Total Revenue</p>
                        <h3 class="text-2xl font-extrabold text-green-600">₹0.00</h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <p class="text-xs font-bold text-slate-500 mb-2 uppercase">Total Requests</p>
                        <h3 class="text-2xl font-extrabold text-slate-800">0</h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <p class="text-xs font-bold text-slate-500 mb-2 uppercase">Successful</p>
                        <h3 class="text-2xl font-extrabold text-slate-800">0</h3>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border shadow-sm">
                        <p class="text-xs font-bold text-slate-500 mb-2 uppercase">Failed / Pending</p>
                        <h3 class="text-2xl font-extrabold text-red-500">0</h3>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border p-6 shadow-sm">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Quick Setup Guide</h3>
                    <div class="flex gap-4 items-center bg-slate-50 p-4 rounded-xl border">
                        <div class="w-12 h-12 bg-red-600 rounded-full flex items-center justify-center text-white font-bold text-xl cursor-pointer">
                            ▶
                        </div>
                        <div>
                            <p class="font-bold text-slate-800">Watch Tutorial</p>
                            <p class="text-sm text-slate-500">Learn how to setup IMAP and get your first payment.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🔥 2. TRANSACTIONS SECTION -->
            <div id="section-transactions" class="content-section hidden">
                <h1 class="text-2xl font-bold text-slate-800 mb-6">Transactions</h1>
                <div class="bg-white rounded-2xl border p-12 text-center shadow-sm">
                    <div class="text-5xl mb-4">🧾</div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">No transactions found</h3>
                    <p class="text-slate-500">Your payments will appear here once you start receiving them.</p>
                </div>
            </div>

            <!-- 🔥 3. PAYMENT LINKS SECTION -->
            <div id="section-payment-links" class="content-section hidden">
                <h1 class="text-2xl font-bold text-slate-800 mb-1">Payment Links</h1>
                <p class="text-slate-500 mb-6">Create and manage checkout URLs to share with your customers.</p>

                <div class="bg-white rounded-2xl border p-6 shadow-sm mb-6 max-w-2xl">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Generate Payment Link</h3>
                    <div class="flex gap-4">
                        <input type="number" id="linkAmount" placeholder="Enter Amount (₹)" class="flex-1 border-2 border-slate-200 rounded-lg p-3 outline-none focus:border-blue-500 font-semibold">
                        <button onclick="generatePaymentLink(event)" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-blue-700 transition">Generate</button>
                    </div>
                    <div id="linkResult" class="hidden mt-4 p-4 bg-green-50 border border-green-200 rounded-lg break-all">
                        <p class="text-sm font-bold text-green-700 mb-1">Payment Link Generated:</p>
                        <p id="generatedLinkText" class="font-mono text-sm text-green-800 mb-3"></p>
                        <button onclick="copyPaymentLink()" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-green-700">Copy Link</button>
                    </div>
                </div>
            </div>

            <!-- 🔥 4. API KEYS SECTION -->
            <div id="section-api-keys" class="content-section hidden">
                <h1 class="text-2xl font-bold text-slate-800 mb-1">API Keys</h1>
                <p class="text-slate-500 mb-6">Manage your secret API credentials for backend integration.</p>

                <div class="bg-white rounded-2xl border p-6 shadow-sm max-w-2xl">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-lg text-slate-800">Default Key</h3>
                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold">Active</span>
                    </div>
                    <div class="bg-slate-100 p-4 rounded-xl font-mono text-sm mb-6 border flex justify-between items-center">
                        <span id="apiKeyDisplay"><?= $apiKey ? htmlspecialchars($apiKey) : 'Not generated yet' ?></span>
                        <button onclick="copyKey()" class="text-blue-600 hover:text-blue-800 font-bold text-xs uppercase">Copy</button>
                    </div>
                    <button onclick="openApiModal()" class="bg-slate-800 text-white px-6 py-2.5 rounded-lg font-bold hover:bg-slate-900 transition">Generate New Key</button>
                </div>
            </div>

            <!-- 🔥 5. WEBHOOKS SECTION -->
            <div id="section-webhooks" class="content-section hidden">
                <h1 class="text-2xl font-bold text-slate-800 mb-1">Webhooks</h1>
                <p class="text-slate-500 mb-6">Receive real-time HTTP POST notifications when payments succeed.</p>
                <div class="bg-white rounded-2xl border p-12 text-center shadow-sm">
                    <div class="text-5xl mb-4">🪝</div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">No webhooks configured</h3>
                    <p class="text-slate-500">Add your endpoint URL to receive payment alerts.</p>
                </div>
            </div>

            <!-- 🔥 6. INTEGRATIONS SECTION -->
            <div id="section-integrations" class="content-section hidden">
                <h1 class="text-2xl font-bold text-slate-800 mb-1">Integrations</h1>
                <p class="text-slate-500 mb-6">Connect your FamPay Gmail to automate payment verification.</p>

                <div class="bg-white rounded-2xl border p-6 shadow-sm max-w-2xl">
                    <h3 class="font-bold text-lg mb-4 text-slate-800">Automated Payment Verification</h3>
                    <form onsubmit="saveSettings(event)">
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-700 mb-1">Gmail ID</label>
                            <input type="email" id="gmail" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500" placeholder="yourname@gmail.com">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-700 mb-1">Gmail App Password (16 chars)</label>
                            <input type="password" id="app_password" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500" placeholder="Leave blank to keep current">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-700 mb-1">FamPay UPI ID</label>
                            <input type="text" id="upi_id" required class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500" placeholder="username@fam">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-700 mb-1">Merchant Name</label>
                            <input type="text" id="merchant_name" class="w-full border-2 border-slate-200 rounded-lg p-2.5 outline-none focus:border-blue-500" placeholder="e.g. GOKUxFAMAAP">
                        </div>
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold hover:bg-blue-700 transition">Save Settings</button>
                        <span id="saveStatus" class="text-sm font-bold text-green-600 ml-4"></span>
                    </form>
                </div>
            </div>

            <!-- 🔥 7. PROFILE SECTION -->
            <div id="section-profile" class="content-section hidden">
                <h1 class="text-2xl font-bold text-slate-800 mb-1">Profile Settings</h1>
                <p class="text-slate-500 mb-6">Manage your account details.</p>
                <div class="bg-white rounded-2xl border p-6 shadow-sm max-w-2xl">
                    <div class="flex items-center gap-4 mb-6 pb-6 border-b">
                        <img src="<?= htmlspecialchars($user['picture'] ?? 'https://ui-avatars.com/api/?name=User') ?>" class="w-20 h-20 rounded-full border-2 border-slate-200">
                        <div>
                            <h3 class="text-xl font-bold text-slate-800"><?= htmlspecialchars($user['name'] ?? 'User') ?></h3>
                            <p class="text-slate-500"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                        </div>
                    </div>
                    <button onclick="logout()" class="bg-red-50 text-red-600 px-6 py-2.5 rounded-lg font-bold hover:bg-red-100 transition border border-red-200">Logout Account</button>
                </div>
            </div>

        </div>
    </main>

    <!-- 🔥 GET API KEY MODAL (With WhatsApp, Pin, Name) -->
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
                <button type="submit" id="genBtn" class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold shadow-lg hover:bg-blue-700 transition">
                    Generate Key
                </button>
            </form>

            <!-- Key Result -->
            <div id="keyResult" class="hidden mt-6">
                <p class="text-sm font-bold text-green-600 mb-2">✅ API Key Generated Successfully!</p>
                <div class="bg-slate-100 p-3 rounded-lg font-mono text-sm break-all border border-slate-200" id="apiKeyText"></div>
                <button onclick="copyKey()" class="mt-3 w-full bg-slate-800 text-white py-2 rounded-lg font-bold text-sm">Copy API Key</button>
            </div>
        </div>
    </div>

    <script>
        const existingApiKey = "<?= $apiKey ?>"; // 🔥 PHP thi JS ma key pass kari

        // 🔥 Sidebar Navigation Logic
        function showSection(sectionId) {
            document.querySelectorAll('.content-section').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.sidebar-link').forEach(el => {
                el.classList.remove('bg-blue-600', 'text-white');
                el.classList.add('text-slate-300', 'hover:bg-slate-800');
            });
            
            document.getElementById('section-' + sectionId).classList.remove('hidden');
            
            const activeLink = document.getElementById('link-' + sectionId);
            if(activeLink) {
                activeLink.classList.add('bg-blue-600', 'text-white');
                activeLink.classList.remove('text-slate-300', 'hover:bg-slate-800');
            }
            
            document.getElementById('page-title').innerText = activeLink.innerText.trim();
        }

        function logout() {
            fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/');
        }

        // 🔥 Modal Logic
        function openApiModal() { 
            document.getElementById('apiModal').classList.remove('hidden'); 
            document.getElementById('apiModal').classList.add('flex'); 
        }
        function closeApiModal() { 
            document.getElementById('apiModal').classList.add('hidden'); 
            document.getElementById('apiModal').classList.remove('flex'); 
        }

        // 🔥 Generate API Key Logic
        async function generateApiKey(e) {
            e.preventDefault();
            const btn = document.getElementById('genBtn');
            btn.innerText = 'Generating...';
            btn.disabled = true;

            const data = {
                name: document.getElementById('fullName').value,
                whatsapp: document.getElementById('whatsapp').value,
                pincode: document.getElementById('pincode').value
            };

            try {
                await fetch('/api/save_profile.php', {
                    method: 'POST', body: JSON.stringify(data), headers: {'Content-Type': 'application/json'}
                });

                const res = await fetch('/api/generate_key.php', { method: 'POST' });
                const result = await res.json();

                if(result.ok) {
                    document.getElementById('apiForm').classList.add('hidden');
                    document.getElementById('keyResult').classList.remove('hidden');
                    document.getElementById('apiKeyText').innerText = result.api_key;
                    document.getElementById('apiKeyDisplay').innerText = result.api_key; 
                } else {
                    alert('Error generating key');
                }
            } catch(err) {
                alert('Network error');
            } finally {
                btn.innerText = 'Generate Key';
                btn.disabled = false;
            }
        }

        function copyKey() {
            const key = document.getElementById('apiKeyText').innerText || document.getElementById('apiKeyDisplay').innerText;
            navigator.clipboard.writeText(key);
            alert('API Key Copied!');
        }

        // 🔥 FIXED: Real Payment Link Generation Logic
        async function generatePaymentLink(event) {
            const amount = document.getElementById('linkAmount').value;
            if(!amount || amount <= 0) return alert('Please enter a valid amount.');
            if(!existingApiKey) return alert('Please generate an API key first from the API Keys section.');

            const btn = event.target;
            const originalText = btn.innerText;
            btn.innerText = 'Generating...';
            btn.disabled = true;

            try {
                // Tamari api.php ne call karyu
                const res = await fetch('api.php?action=create_order', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ api_key: existingApiKey, amount: amount })
                });
                const data = await res.json();

                if(data.success) {
                    // Link banavyo (tamara domain sathe)
                    const payLink = `${window.location.origin}/checkout.php?order_id=${data.order_id}`;
                    
                    document.getElementById('generatedLinkText').innerText = payLink;
                    document.getElementById('linkResult').classList.remove('hidden');
                } else {
                    alert('Error: ' + data.error);
                }
            } catch(e) {
                alert('Network error. Could not generate link.');
            } finally {
                btn.innerText = originalText;
                btn.disabled = false;
            }
        }

        // 🔥 Copy Payment Link
        function copyPaymentLink() {
            const linkText = document.getElementById('generatedLinkText').innerText;
            if(linkText) {
                navigator.clipboard.writeText(linkText);
                alert('Payment Link Copied!');
            }
        }

        // 🔥 Save Settings Logic
        async function saveSettings(e) {
            e.preventDefault();
            const status = document.getElementById('saveStatus');
            status.innerText = 'Saving...';
            
            const data = {
                gmail: document.getElementById('gmail').value,
                app_password: document.getElementById('app_password').value,
                upi_id: document.getElementById('upi_id').value,
                merchant_name: document.getElementById('merchant_name').value
            };

            try {
                const res = await fetch('/api/connect.php', { 
                    method: 'POST', 
                    body: JSON.stringify(data), 
                    headers: {'Content-Type': 'application/json'} 
                });
                const result = await res.json();
                if(result.ok) {
                    status.style.color = '#16a34a';
                    status.innerText = 'Settings Saved!';
                } else {
                    status.style.color = '#dc2626';
                    status.innerText = 'Error saving!';
                }
            } catch(err) {
                status.style.color = '#dc2626';
                status.innerText = 'Network Error!';
            }
        }
    </script>
</body>
</html>
