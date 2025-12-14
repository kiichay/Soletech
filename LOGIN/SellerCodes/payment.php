<?php
session_start();
include '../../API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$plan_id = $_GET['plan_id'] ?? null;

if (!$plan_id) {
    die("Invalid plan.");
}

$pdo = new PDO("mysql:host=localhost;dbname=capstone", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Get plan details
$stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
$stmt->execute([$plan_id]);
$plan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$plan) {
    die("Plan not found.");
}

// Log page access
logActivity(
    $user_id,
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed payment page for plan: ' . $plan['name'],
    'payment.php',
    'success'
);

$features_stmt = $pdo->prepare("SELECT feature FROM subscription_features WHERE plan_id = ? ORDER BY id");
$features_stmt->execute([$plan_id]);
$features = $features_stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribe to <?php echo htmlspecialchars($plan['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#1e40af',
                        accent: '#10b981',
                        neutral: '#6b7280'
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-50 min-h-screen">
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-4xl mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold text-gray-900">Subscription Payment</h1>
                <a href="home.php" class="text-primary hover:text-secondary transition-colors">
                    ← Back to Dashboard
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 py-8">
        Plan Details Card
        <div class="bg-white rounded-xl shadow-lg border border-gray-200 mb-8">
            <div class="p-8">
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-primary/10 rounded-full mb-4">
                        <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                        </svg>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-900 mb-2">
                        <?php echo htmlspecialchars($plan['name']); ?>
                    </h2>
                    <div class="text-4xl font-bold text-primary mb-2">
                        ₱<?php echo number_format($plan['price'], 2); ?>
                        <span class="text-lg font-normal text-gray-600">/<?php echo htmlspecialchars($plan['billing'] ?? 'month'); ?></span>
                    </div>
                    <?php if (isset($plan['description']) && !empty($plan['description'])): ?>
                        <p class="text-gray-600 max-w-md mx-auto">
                            <?php echo htmlspecialchars($plan['description']); ?>
                        </p>
                    <?php endif; ?>

                    <?php if (isset($plan['popular']) && $plan['popular']): ?>
                        <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-accent text-white mt-2">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                            </svg>
                            Most Popular
                        </div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($features)): ?>
                    <div class="border-t pt-6">
                        <h3 class="font-semibold text-gray-900 mb-4 text-center">What's included:</h3>
                        <div class="grid grid-cols-1 gap-3">
                            <?php foreach ($features as $feature): ?>
                                <div class="flex items-center space-x-3">
                                    <svg class="w-5 h-5 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span class="text-gray-700"><?php echo htmlspecialchars($feature); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="border-t pt-6">
                        <p class="text-center text-gray-500 italic">No specific features listed for this plan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        Payment Form
        <div class="bg-white rounded-xl shadow-lg border border-gray-200">
            <div class="p-8">
                <h3 class="text-xl font-semibold text-gray-900 mb-6">Choose Payment Method</h3>

                <form method="POST" id="paymentForm" class="space-y-6">
                    <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">

                    Payment Method Selection
                    <div class="space-y-4">
                        <label class="block text-sm font-medium text-gray-700 mb-3">
                            Select your preferred payment method:
                        </label>

                        <div class="grid grid-cols-1 gap-4">
                            GCash Option
                            <label class="relative flex items-center p-4 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-primary transition-colors">
                                <input type="radio" name="payment_method" value="gcash" class="sr-only" required>
                                <div class="flex items-center space-x-4 w-full">
                                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <svg class="w-6 h-6 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" />
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <div class="font-medium text-gray-900">GCash</div>
                                        <div class="text-sm text-gray-500">Pay using your GCash wallet</div>
                                    </div>
                                    <div class="radio-indicator w-5 h-5 border-2 border-gray-300 rounded-full"></div>
                                </div>
                            </label>
<!-- 
                            PayPal Option
                            <label class="relative flex items-center p-4 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-primary transition-colors">
                                <input type="radio" name="payment_method" value="paypal" class="sr-only">
                                <div class="flex items-center space-x-4 w-full">
                                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <svg class="w-6 h-6 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106zm14.146-14.42a3.35 3.35 0 0 0-.607-.541c-.013.076-.026.175-.041.26-.93 4.778-4.005 7.201-9.138 7.201h-2.19a.9.9 0 0 0-.89.756l-.94 5.982a.5.5 0 0 0 .495.581h3.465a.9.9 0 0 0 .89-.756l.883-5.6a.9.9 0 0 1 .89-.756h1.52c3.73 0 6.647-1.5 7.497-5.85.362-1.85.131-3.391-.834-4.277z" />
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <div class="font-medium text-gray-900">PayPal</div>
                                        <div class="text-sm text-gray-500">Secure payment with PayPal</div>
                                    </div>
                                    <div class="radio-indicator w-5 h-5 border-2 border-gray-300 rounded-full"></div>
                                </div>
                            </label>

                            Credit/Debit Card Option
                            <label class="relative flex items-center p-4 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-primary transition-colors">
                                <input type="radio" name="payment_method" value="card" class="sr-only">
                                <div class="flex items-center space-x-4 w-full">
                                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <div class="font-medium text-gray-900">Credit/Debit Card</div>
                                        <div class="text-sm text-gray-500">Visa, Mastercard, and more</div>
                                    </div>
                                    <div class="radio-indicator w-5 h-5 border-2 border-gray-300 rounded-full"></div>
                                </div>
                            </label> -->
                        </div>
                    </div>

                    Security Notice
                    <div class="bg-gray-50 rounded-lg p-4">
                        <div class="flex items-start space-x-3">
                            <svg class="w-5 h-5 text-gray-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                            <div>
                                <p class="text-sm text-gray-600">
                                    <span class="font-medium">Secure Payment:</span> Your payment information is encrypted and secure. You can cancel your subscription at any time.
                                </p>
                            </div>
                        </div>
                    </div>

                    Submit Button
                    <button type="submit" class="w-full bg-primary hover:bg-secondary text-white font-semibold py-4 px-6 rounded-lg transition-colors duration-200 flex items-center justify-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        <span>Complete Payment - ₱<?php echo number_format($plan['price'], 2); ?></span>
                    </button>
                </form>
            </div>
        </div>

        Terms and Conditions
        <div class="text-center mt-6">
            <p class="text-sm text-gray-500">
                By completing this purchase, you agree to our
                <a href="terms.php" class="text-primary hover:underline">Terms of Service</a> and
                <a href="privacy.php" class="text-primary hover:underline">Privacy Policy</a>.
            </p>
        </div>
    </main>

    <script>
        // Enhanced form handling with visual feedback
        document.getElementById("paymentForm").addEventListener("submit", function(e) {
            e.preventDefault();

            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;

            // Show loading state
            submitButton.innerHTML = `
                <svg class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Processing...</span>
            `;
            submitButton.disabled = true;

            const method = document.querySelector('input[name="payment_method"]:checked').value;
            const planId = "<?php echo $plan['id']; ?>";

            // Simulate processing delay
            setTimeout(() => {
                if (method === "gcash") {
                    window.location.href = "gcash_payment.php?plan_id=" + planId;
                } else {
                    this.action = "process_payment.php";
                    this.submit();
                }
            }, 1000);
        });

        // Enhanced radio button styling
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Reset all labels
                document.querySelectorAll('label').forEach(label => {
                    label.classList.remove('border-primary', 'bg-primary/5');
                    label.classList.add('border-gray-200');
                    const indicator = label.querySelector('.radio-indicator');
                    if (indicator) {
                        indicator.classList.remove('border-primary', 'bg-primary');
                        indicator.classList.add('border-gray-300');
                        indicator.innerHTML = '';
                    }
                });

                // Style selected label
                const selectedLabel = this.closest('label');
                selectedLabel.classList.remove('border-gray-200');
                selectedLabel.classList.add('border-primary', 'bg-primary/5');

                const selectedIndicator = selectedLabel.querySelector('.radio-indicator');
                selectedIndicator.classList.remove('border-gray-300');
                selectedIndicator.classList.add('border-primary', 'bg-primary');
                selectedIndicator.innerHTML = `
                    <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                `;
            });
        });
    </script>
</body>

</html>