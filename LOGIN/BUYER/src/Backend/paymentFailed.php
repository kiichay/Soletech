<!-- ============================================ -->
<!-- payment-failed.php -->
<?php
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}


$checkoutId = $_GET['checkout_id'] ?? null;
$orderDetails = null;

if ($checkoutId) {
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, gp.payment_status, gp.invoice_url 
            FROM checkout c
            LEFT JOIN gcash_payment gp ON c.checkout_id = gp.checkout_id
            WHERE c.checkout_id = ?
        ");
        $stmt->execute([$checkoutId]);
        $orderDetails = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching order details: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f44336 0%, #e91e63 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 20px;
            padding: 50px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
        }
        
        .error-icon {
            width: 100px;
            height: 100px;
            background: #f44336;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease-out;
        }
        
        .error-icon svg {
            width: 60px;
            height: 60px;
            stroke: white;
            stroke-width: 3;
            stroke-linecap: round;
        }
        
        h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 15px;
        }
        
        p {
            color: #666;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .order-details {
            background: #f5f5f5;
            padding: 25px;
            border-radius: 10px;
            margin: 25px 0;
            text-align: left;
        }
        
        .order-details h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: #666;
            font-weight: 500;
        }
        
        .detail-value {
            color: #333;
            font-weight: 600;
        }
        
        ul {
            text-align: left;
            margin: 20px auto;
            max-width: 350px;
            color: #666;
        }
        
        ul li {
            margin: 8px 0;
        }
        
        .btn {
            display: inline-block;
            padding: 15px 40px;
            background: #f44336;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            margin: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            background: #e91e63;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(244, 67, 54, 0.4);
        }
        
        .btn-secondary {
            background: #9C27B0;
        }
        
        .btn-secondary:hover {
            background: #7B1FA2;
        }
        
        .btn-retry {
            background: #FF9800;
        }
        
        .btn-retry:hover {
            background: #F57C00;
        }
        
        @keyframes scaleIn {
            from {
                transform: scale(0);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }
        
        @media (max-width: 600px) {
            .container {
                padding: 30px 20px;
            }
            
            h1 {
                font-size: 24px;
            }
            
            .btn {
                display: block;
                margin: 10px 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-icon">
            <svg viewBox="0 0 52 52">
                <line x1="16" y1="16" x2="36" y2="36"/>
                <line x1="36" y1="16" x2="16" y2="36"/>
            </svg>
        </div>
        
        <h1>Payment Failed</h1>
        <p>Unfortunately, your payment could not be processed.</p>
        
        <?php if ($orderDetails): ?>
        <div class="order-details">
            <h3>Order Information</h3>
            <div class="detail-row">
                <span class="detail-label">Order ID:</span>
                <span class="detail-value">#<?= htmlspecialchars($checkoutId) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Payment Status:</span>
                <span class="detail-value" style="color: #f44336;"><?= htmlspecialchars($orderDetails['payment_status']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Amount:</span>
                <span class="detail-value">₱<?= number_format($orderDetails['total'], 2) ?></span>
            </div>
        </div>
        
        <?php if ($orderDetails['invoice_url'] && $orderDetails['payment_status'] === 'Pending'): ?>
        <p style="color: #FF9800; font-weight: 600;">Your payment link is still active. You can retry the payment.</p>
        <a href="<?= htmlspecialchars($orderDetails['invoice_url']) ?>" class="btn btn-retry">Retry Payment</a>
        <?php endif; ?>
        <?php endif; ?>
        
        <p>This could be due to:</p>
        <ul>
            <li>Insufficient funds in your account</li>
            <li>Payment cancellation by user</li>
            <li>Network connection timeout</li>
            <li>Invalid payment details</li>
            <li>Payment gateway error</li>
        </ul>
        
        <p>Please try again or contact our support team if the problem persists.</p>
        
        <a href="/LOGIN/BUYER/src/buyer-dashboard.php" class="btn">Return to Cart</a>
        <a href="/LOGIN/BUYER/src/buyer-dashboard.php" class="btn btn-secondary">Continue Shopping</a>
    </div>
</body>
</html>