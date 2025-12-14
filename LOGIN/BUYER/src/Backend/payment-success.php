<!-- ==================== -->
<!-- payment-success.php -->
<!-- ==================== -->
<?php
session_start();
include_once '../../../API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$checkout_id = $_GET['checkout_id'] ?? null;
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
    
if ($conn->connect_error) {
    throw new Exception("Database connection failed: " . $conn->connect_error);
}

$buyer_username = $_SESSION['username'] ?? 'Unknown';

if ($checkout_id && isset($_SESSION['user_id'])) {
    $buyer_id = $_SESSION['user_id'];

    // Update coupon_usage if it exists and is unpaid
    $sql = "UPDATE coupon_usage 
            SET status = 'paid'
            WHERE order_id = ? AND buyer_id = ? AND status = 'unpaid'";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $checkout_id, $buyer_id);
    $stmt->execute();
    $stmt->close();

    // Log successful payment
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Paylater Payment Successful',
        'Paylater Payment successful for checkout ID: ' . $checkout_id,
        'Payment Success Page',
        'success'
    );

} else {
    // Log failed payment
logActivity(
        isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0,
        'buyer',
        $buyer_username,
        'Paylater Payment Failed',
        'Paylater Payment failed or missing checkout ID.',
        'Payment Success Page',
        'error'
    );

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .success-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 50px;
            text-align: center;
            max-width: 500px;
            width: 100%;
            animation: slideUp 0.5s ease-out;
        }
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease-out 0.2s both;
        }
        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }
        .success-icon svg {
            width: 50px;
            height: 50px;
            stroke: white;
            stroke-width: 3;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
        }
        h1 {
            color: #10b981;
            font-size: 32px;
            margin-bottom: 15px;
        }
        p {
            color: #666;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .order-info {
            background: #f0fdf4;
            border: 2px solid #10b981;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .order-info p {
            margin: 5px 0;
            color: #059669;
            font-weight: 600;
        }
        .btn-container {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #f3f4f6;
            color: #333;
        }
        .btn-secondary:hover {
            background: #e5e7eb;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <svg viewBox="0 0 52 52">
                <path d="M14 27l8 8 16-16"/>
            </svg>
        </div>
        
        <h1>Payment Successful!</h1>
        <p>Your pay later order has been paid successfully. Thank you for your payment!</p>
        
        <?php if ($checkout_id): ?>
        <div class="order-info">
            <p>Order ID: #<?php echo htmlspecialchars($checkout_id); ?></p>
            <p>Status: Paid</p>
        </div>
        <?php endif; ?>
        
        <div class="btn-container">
            <a href="/LOGIN/BUYER/src/buyer-products.php" class="btn btn-secondary">Continue Shopping</a>
            <a href="/LOGIN/BUYER/src/buyer-checkout.php" class="btn btn-primary">View Orders</a>
        </div>
    </div>

    <script>
        // Verify payment in background
        sessionStorage.setItem('paylater_checkout_id', '<?php echo $checkout_id; ?>');
        
        // Auto-redirect after 5 seconds
        setTimeout(() => {
            window.location.href = '/LOGIN/BUYER/src/buyer-products.php';
        }, 5000);
    </script>
</body>
</html>