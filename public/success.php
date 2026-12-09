<?php
require_once __DIR__ . '/../config.php';
$orderId = $_GET['order_id'] ?? '';

if (empty($orderId)) {
    die("Order ID is missing!");
}

// ડેટાબેઝમાંથી ઓર્ડરની ડિટેલ્સ લાવો
$url = rtrim(FIREBASE_DB_URL, '/') . '/orders/' . urlencode($orderId) . '.json';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$order = json_decode(curl_exec($ch), true);
curl_close($ch);

// જો ઓર્ડર ના મળે અથવા પેમેન્ટ ના થયું હોય તો ફેલ પેજ પર મોકલો
if (!$order || ($order['status'] ?? '') !== 'paid') {
    header("Location: /failed.php?order_id=" . urlencode($orderId));
    exit;
}

$amount = $order['amount'] ?? '0';
$utr = $order['utr'] ?? 'Processing...';
$merchant_name = $order['merchant_name'] ?? 'FamGateway';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Payment Successful - FamGateway</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; margin: 0; padding: 0; }
        
        /* લાઇટ થીમ બેકગ્રાઉન્ડ */
        body { 
            background: #f0f7ff; 
            color: #1e293b; 
            min-height: 100vh; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            padding: 20px; 
        }
        
        /* મુખ્ય કાર્ડ */
        .container { 
            width: 100%; 
            max-width: 400px; 
            background: #fff; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.05); 
            overflow: hidden; 
            border: 1px solid #e2e8f0; 
            display: flex; 
            flex-direction: column; 
            text-align: center;
            padding: 40px 30px;
        }

        /* સક્સેસ આઇકન */
        .icon-box { 
            width: 80px; 
            height: 80px; 
            background: #dcfce7; 
            color: #16a34a; 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            margin: 0 auto 20px; 
        }
        
        .icon-box svg { 
            width: 40px; 
            height: 40px; 
            stroke-width: 3;
        }

        h1 { 
            color: #0f172a; 
            margin: 0 0 10px; 
            font-size: 24px; 
            font-weight: 800;
        }

        p.subtitle { 
            color: #64748b; 
            margin: 0 0 25px; 
            font-size: 14px; 
            line-height: 1.5;
        }

        /* ડિટેલ્સ બોક્સ (ચેકઆઉટ પેજ જેવું જ) */
        .details { 
            background: #f8fafc; 
            border: 1px solid #e2e8f0; 
            border-radius: 12px; 
            padding: 15px; 
            text-align: left; 
            margin-bottom: 25px; 
        }

        .row { 
            display: flex; 
            justify-content: space-between; 
            margin-bottom: 12px; 
            font-size: 14px; 
        }
        
        .row:last-child { 
            margin-bottom: 0; 
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
        }

        .row span:first-child { 
            color: #64748b; 
            font-weight: 600;
        }

        .row span:last-child { 
            color: #0f172a; 
            font-weight: 800; 
            font-family: monospace;
            font-size: 15px;
        }

        /* બટન */
        .btn { 
            display: inline-block; 
            background: #3b82f6; 
            color: white; 
            text-decoration: none; 
            padding: 14px 24px; 
            border-radius: 10px; 
            font-weight: 700; 
            font-size: 15px;
            width: 100%; 
            transition: 0.2s; 
            border: none;
        }

        .btn:hover { 
            background: #2563eb; 
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- લીલું ટિક માર્ક આઇકન -->
        <div class="icon-box">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>
        
        <h1>Payment Successful!</h1>
        <p class="subtitle">તમારું પેમેન્ટ સફળતાપૂર્વક પૂર્ણ થઈ ગયું છે.</p>
        
        <div class="details">
            <div class="row">
                <span>Amount Paid</span>
                <span>₹<?= htmlspecialchars($amount) ?></span>
            </div>
            <div class="row">
                <span>Order ID</span>
                <span><?= htmlspecialchars($orderId) ?></span>
            </div>
            <div class="row">
                <span>UTR Number</span>
                <span><?= htmlspecialchars($utr) ?></span>
            </div>
        </div>

        <a href="/" class="btn">Back to Home</a>
    </div>

</body>
</html>
