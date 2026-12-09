<div class="mb-6">
    <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-1">Webhooks</h1>
    <p class="text-sm text-slate-500">Receive real-time HTTP POST notifications whenever customer payments succeed.</p>
</div>

<div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 flex items-start gap-3">
    <svg class="w-5 h-5 text-red-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
    <div>
        <p class="text-sm font-bold text-red-800">Action Required: You must connect your FamPay Gmail App Password before you can configure webhooks.</p>
    </div>
</div>

<div class="bg-white rounded-2xl border shadow-sm p-5 md:p-6 max-w-2xl">
    <h3 class="font-bold text-base text-slate-800 mb-4">Add Webhook Endpoint</h3>
    <form onsubmit="saveWebhook(event)">
        <div class="mb-4">
            <label class="block text-xs font-bold text-slate-700 mb-1">Payload URL</label>
            <input type="url" id="webhookUrl" required class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500 bg-slate-50 focus:bg-white transition" placeholder="https://your-server.com/webhook">
        </div>
        <button type="submit" class="bg-[#2563eb] text-white px-6 py-2 rounded-lg text-xs font-bold shadow hover:bg-blue-700">Save Webhook</button>
    </form>
</div>

<script>
    function saveWebhook(e) {
        e.preventDefault();
        alert('Webhook saved successfully! (Backend logic will go here)');
        // Ahiya tame api.php ma action=save_webhook call kari shako
    }
</script>
