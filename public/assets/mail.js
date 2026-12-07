// 🔥 Firebase Config & Auth
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-app.js";
import { getAuth, signInWithPopup, GoogleAuthProvider } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-auth.js";

const firebaseConfig = {
    apiKey: "AIzaSyAjN66-bg3Wg1HgVjrytPcf4_DOZYNeI18",
    authDomain: "gokuxpro-f5524.web.app",
    databaseURL: "https://gokuxpro-f5524-default-rtdb.firebaseio.com",
    projectId: "gokuxpro-f5524",
    storageBucket: "gokuxpro-f5524.firebasestorage.app",
    messagingSenderId: "604724860346",
    appId: "1:604724860346:web:3070a49d08c5b2d2bcf983"
};

const app = initializeApp(firebaseConfig);
const auth = getAuth(app);
const provider = new GoogleAuthProvider();

window.doGoogleLogin = async function() {
    const btn = document.getElementById('googleLoginBtn');
    if(btn) btn.innerText = "Connecting...";
    
    try {
        const result = await signInWithPopup(auth, provider);
        const idToken = await result.user.getIdToken(true);
        
        const response = await fetch("/auth.php", {
            method: "POST", credentials: "same-origin",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ idToken })
        });
        const data = await response.json();
        if (data.ok) { window.location.reload(); } 
        else { alert("Login failed: " + data.error); if(btn) btn.innerText = "Continue with Google"; }
    } catch (error) {
        alert("Google Login Error: " + error.message);
        if(btn) btn.innerText = "Continue with Google";
    }
}

// 🔥 Modals
window.openLoginModal = function() { document.getElementById('loginModal').classList.add('active'); }
window.closeLoginModal = function() { document.getElementById('loginModal').classList.remove('active'); }
window.openDashboardModal = function() { if(document.getElementById('dashboardModal')) document.getElementById('dashboardModal').classList.add('active'); }
window.closeDashboardModal = function() { if(document.getElementById('dashboardModal')) document.getElementById('dashboardModal').classList.remove('active'); }

window.logout = function() {
    fetch('/logout.php', { method: 'POST' }).then(() => window.location.href = '/');
}

// 🔥 Toast
window.showToast = function() {
    const toast = document.getElementById("toast");
    if(!toast) return;
    toast.style.visibility = "visible"; toast.style.opacity = "1"; toast.style.bottom = "50px";
    setTimeout(function(){ toast.style.visibility = "hidden"; toast.style.opacity = "0"; toast.style.bottom = "30px"; }, 3000);
}

// 🔥 Dashboard Logic
document.addEventListener('DOMContentLoaded', () => {
    // Reveal Animations
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    // Dashboard Setup
    const isLoggedIn = document.body.dataset.loggedIn === 'true';
    if(!isLoggedIn) return;

    const connectForm = document.getElementById('connectForm');
    if(connectForm) {
        connectForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('saveBtn');
            const status = document.getElementById('statusMsg');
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
                if (result.ok) {
                    status.style.color = '#10b981'; status.textContent = 'Settings saved successfully!';
                    document.getElementById('app_password').value = '';
                } else { throw new Error(result.error || 'Failed to save'); }
            } catch (err) {
                status.style.color = '#ef4444'; status.textContent = err.message;
            } finally { btn.innerText = 'Save Settings'; btn.disabled = false; }
        });
    }

    const genKeyBtn = document.getElementById('genKeyBtn');
    if(genKeyBtn) {
        genKeyBtn.addEventListener('click', async () => {
            if(!confirm('Are you sure? The old API key will stop working.')) return;
            genKeyBtn.innerText = 'Generating...'; genKeyBtn.disabled = true;
            try {
                const res = await fetch('/api/generate_key.php', { method: 'POST' });
                const data = await res.json();
                if(data.ok) {
                    document.getElementById('apiKeyContainer').textContent = data.api_key;
                    window.location.reload(); 
                } else { alert('Error: ' + data.error); }
            } catch(e) { alert('Failed to generate key'); } finally { genKeyBtn.innerText = 'Generate New Key'; genKeyBtn.disabled = false; }
        });
    }

    const genLinkBtn = document.getElementById('genLinkBtn');
    if(genLinkBtn) {
        genLinkBtn.addEventListener('click', async () => {
            const amount = document.getElementById('linkAmount').value;
            const existingApiKey = document.body.dataset.apiKey;
            
            if(!amount || amount <= 0) return alert('Please enter a valid amount.');
            if(!existingApiKey) return alert('Please generate an API key first.');

            genLinkBtn.innerText = 'Wait...'; genLinkBtn.disabled = true;

            try {
                const res = await fetch('api.php?action=create_order', {
                    method: 'POST', headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ api_key: existingApiKey, amount: amount })
                });
                const data = await res.json();

                if(data.success) {
                    const payLink = `${window.location.origin}/checkout.php?order_id=${data.order_id}`;
                    document.getElementById('generatedLink').textContent = payLink;
                    document.getElementById('linkResult').style.display = 'block';
                } else { alert('Error: ' + data.error); }
            } catch(e) { alert('Network error.'); } finally { genLinkBtn.innerText = 'Gen'; genLinkBtn.disabled = false; }
        });
    }
});

window.copyKey = function() {
    const key = document.getElementById('apiKeyContainer').textContent.trim();
    if(key && key !== 'Not generated yet') { navigator.clipboard.writeText(key); showToast(); } 
    else { alert('Please generate an API Key first.'); }
}

window.copyPaymentLink = function() {
    const link = document.getElementById('generatedLink').textContent.trim();
    if(link) { navigator.clipboard.writeText(link); showToast(); }
}
