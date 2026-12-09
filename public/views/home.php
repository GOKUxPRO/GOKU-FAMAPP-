<?php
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
uasort($userOrders, function($a, $b) { return ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0); });
$merchantId = 'MID-' . strtoupper(substr(md5($uid), 0, 10));
$isImapConnected = !empty($userData['settings']['gmail']);
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Good evening, <?= explode(' ', $user['name'] ?? 'User')[0] ?> 👋</h1>
        <p class="text-sm text-slate-500">Here's what's happening with your API today.</p>
    </div>
    <div class="flex gap-2">
        <div class="bg-white border px-3 py-1.5 rounded-full text-xs font-semibold text-slate-600 flex items-center gap-2 shadow-sm">MID: <?= $merchantId ?></div>
        <div class="<?= $isImapConnected ? 'bg-emerald-50 border-emerald-200 text-emerald-600' : 'bg-orange-50 border-orange-200 text-orange-600' ?> border px-3 py-1.5 rounded-full text-xs font-bold flex items-center gap-1 shadow-sm">
            <?= $isImapConnected ? 'IMAP Sync Healthy' : 'IMAP Not Configured' ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border shadow-sm">
        <p class="text-[11px] font-bold text-slate-500 tracking-wider mb-2">TOTAL REVENUE</p>
        <h3 class="text-3xl font-extrabold text-emerald-500">₹<?= number_format($totalRevenue, 2) ?></h3>
    </div>
    <div class="bg-white p-5 rounded-2xl border shadow-sm">
        <p class="text-[11px] font-bold text-slate-500 tracking-wider mb-2">TOTAL REQUESTS</p>
        <h3 class="text-3xl font-extrabold text-slate-800"><?= $totalRequests ?></h3>
    </div>
    <div class="bg-white p-5 rounded-2xl border shadow-sm">
        <p class="text-[11px] font-bold text-slate-500 tracking-wider mb-2">SUCCESSFUL</p>
        <h3 class="text-3xl font-extrabold text-slate-800"><?= $successful ?></h3>
    </div>
    <div class="bg-white p-5 rounded-2xl border shadow-sm">
        <p class="text-[11px] font-bold text-slate-500 tracking-wider mb-2">FAILED / PENDING</p>
        <h3 class="text-3xl font-extrabold text-red-500"><?= $pending ?></h3>
    </div>
</div>

<div class="bg-white rounded-2xl border shadow-sm overflow-hidden">
    <div class="p-5 md:p-6 flex justify-between items-center border-b">
        <div>
            <h3 class="font-bold text-base md:text-lg text-slate-800">Recent Transactions</h3>
            <p class="text-xs text-slate-500 mt-1">Your last 5 orders</p>
        </div>
        <a href="dashboard.php?page=transactions" class="border px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-slate-50">View All</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse whitespace-nowrap">
            <thead><tr class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b"><th class="p-4 font-bold">Order ID</th><th class="p-4 font-bold">Amount</th><th class="p-4 font-bold">Status</th></tr></thead>
            <tbody>
                <?php if (empty($userOrders)): ?>
                    <tr><td colspan="3" class="p-12 text-center text-slate-400">No transactions yet</td></tr>
                <?php else: ?>
                    <?php $count = 0; foreach ($userOrders as $oid => $o): if($count >= 5) break; $count++; ?>
                        <tr class="border-b hover:bg-slate-50 text-sm">
                            <td class="p-4 font-mono text-slate-700"><?= htmlspecialchars($oid) ?></td>
                            <td class="p-4 font-bold text-slate-800">₹<?= number_format((float)($o['amount'] ?? 0), 2) ?></td>
                            <td class="p-4"><span class="px-2 py-1 rounded text-[10px] uppercase font-bold <?= ($o['status'] ?? '') === 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>"><?= $o['status'] ?? 'pending' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
