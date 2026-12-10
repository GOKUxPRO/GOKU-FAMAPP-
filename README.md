# ⚡ FamGateway (GOKU-FAMAPP) - Automated UPI Payment Verification

FamGateway is a premium, automated UPI payment verification system built for developers and small businesses. It connects seamlessly with your Gmail to read FamApp transaction emails via IMAP, extracts the UTR (Unique Transaction Reference) and amount, and automatically matches them with pending orders in real-time.

---

## 🚀 Features

### Core Functionality
*   **Gmail IMAP Integration:** Automatically reads payment confirmation emails from FamApp.
*   **Auto-Matching Engine:** Matches incoming payments with pending orders based on the exact amount and UTR.
*   **Background Worker:** Runs continuously (with smart traffic control) to verify emails only for active pending orders, preventing Gmail rate limits.
*   **Manual UTR Verification:** Allows users to manually enter a UTR if auto-matching takes time.
*   **Multi-Account Manager:** Add up to 5 different Gmail/UPI accounts. Set one as **Primary** (active) and keep others on standby.

### Developer & Dashboard Features
*   **Premium UI/UX:** Built with Tailwind CSS, featuring a fully responsive mobile-first design, dynamic modals, and smooth toast notifications.
*   **Secure API Keys:** Generate, reveal, copy, and roll API keys with a secure masked display.
*   **Payment Link Generator:** Create instant checkout links to share with customers without writing any code.
*   **Webhooks:** Receive real-time POST requests on your server when a payment is successful. Includes HMAC-SHA256 signatures and a built-in test tool.
*   **Dynamic Checkout:** A beautiful, hosted checkout page showing a QR code, exact amount, merchant name, and a 10-minute expiry timer.

### Security & Reliability
*   **Persistent Login:** Uses HMAC-signed cookies (`fam_auth`) so users stay logged in for 30 days, even after server redeploys on Railway.
*   **Data Encryption:** Gmail App Passwords are encrypted at rest using **AES-256-CBC**.
*   **Duplicate Prevention:** Tracks processed email IDs to ensure a single payment is never credited twice.
*   **Order Expiry:** Payment links automatically expire after 10 minutes if unpaid, preventing stale data.
*   **UTR Locks:** Prevents the same UTR from completing multiple different orders.

---

## 🛠️ Tech Stack
*   **Backend:** PHP 8.0+
*   **Database:** Firebase Realtime Database (via Kreait Firebase PHP SDK)
*   **Frontend:** HTML5, Vanilla JS, Tailwind CSS
*   **Authentication:** Firebase Google Auth + HMAC Session Cookies
*   **Email Protocol:** IMAP (Google App Passwords)
*   **Hosting:** Railway (FrankenPHP / Docker)

---

## 📂 Project Structure

```text
├── config.php               # Firebase credentials & Encryption keys
├── db.php                   # Database connection & Crypto functions
├── worker.php               # Background worker (IMAP reading & order matching)
├── src/
│   └── auth.php             # Session management, HMAC cookies, Firebase token verify
├── public/
│   ├── index.php            # Landing page & login
│   ├── dashboard.php        # Main user dashboard (Stats, API, Multi-Account, Webhooks)
│   ├── checkout.php         # Customer payment page
│   ├── success.php          # Payment success page
│   ├── api.php              # Main REST API (create_order, verify_order, etc.)
│   ├── auth.php             # Google Login endpoint
│   └── api/
│       ├── connect.php      # Gmail settings saving
│       ├── generate_key.php # API Key generation
│       ├── save_account.php # Multi-account saving
│       └── save_webhook.php # Webhook configuration
