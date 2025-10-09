<?php
// User's error reporting settings
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- MODIFICATION START ---
// Start the session to access session variables
session_start();
// Get the success message from the session if it exists
$success = $_SESSION['success'] ?? null;
// Unset the message so it doesn't show again on page refresh
unset($_SESSION['success']);
// --- MODIFICATION END ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SOLETECH</title>
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="forgotpass.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main-container">
        <div class="branding-container">
            <img src="images/logo.png" alt="Soletech Carcar Logo" class="logo">
            <h1>Comfort is everything</h1>
            <p>Find the best shoes for comfort in your daily activities</p>
            <img src="images/loginsandal.png" alt="Sandals" class="product-image">
        </div>

        <div class="form-container">
            <h2>Login</h2>

            <?php if ($success): ?>
              <div style="background:#d4edda; color:#155724; padding:10px; border-radius:6px; margin-bottom:15px; text-align:center;">
                <?= htmlspecialchars($success) ?>
              </div>
            <?php endif; ?>
            <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
                <p class="error-message">Invalid username or password. Please try again.</p>
            <?php endif; ?>

            <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
                <p class="success-message">Registration successful! Please log in.</p>
            <?php endif; ?>
            
            <form action="login_process.php" method="post">
                <label for="username">Username :</label>
                <input type="text" id="username" name="username" placeholder="Username" required>

                <label for="password">Password :</label>
                <input type="password" id="password" name="password" placeholder="••••••" required>

                <button type="submit">Login</button>
            </form>

           <div class="forgot-pass">
                <a href="#" id="forgot-link">Forgot Password?</a>
           </div>


            <div class="signup-section">
                <p>Don't have an account? <a href="#" id="signup-link">Signup</a></p>
                
                <div class="role-dropdown" id="role-dropdown">
                    <label for="role">Role:</label>
                    <select id="role-select" name="role">
                        <option value="" disabled selected>Select a role</option>
                        <option value="buyer">Buyer</option>
                        <option value="seller">Seller</option>
                    </select>
                </div>
            </div>
        </div>          
    </div>

    <!-- Forgot Password Modal -->
    <div id="forgotModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeModal">&times;</span>
            <h2>Forgot Password</h2>
            <form id="forgotForm" method="POST">
            <label for="email">Enter Gmail:</label>
            <input type="email" name="email" id="email" required>
            <button type="submit">Send Password</button>
            </form>
            <p id="forgotMsg"></p>
        </div>
    </div>

    <script>
        const signupLink = document.getElementById('signup-link');
        const roleDropdown = document.getElementById('role-dropdown');
        const roleSelect = document.getElementById('role-select');
        const modal = document.getElementById("forgotModal");
        const link = document.getElementById("forgot-link");
        const closeBtn = document.getElementById("closeModal");
        const form = document.getElementById("forgotForm");
        const msg = document.getElementById("forgotMsg");

        signupLink.addEventListener('click', function(event) {
            event.preventDefault();
            roleDropdown.style.display = 'block';
        });

        roleSelect.addEventListener('change', function() {
            const selectedRole = this.value;
            if (selectedRole === 'seller') {
                window.location.href = 'seller_register.php';
            } else if (selectedRole === 'buyer') {
                window.location.href = 'buyer_register.php';
            }
        });

        link.onclick = (e) => { e.preventDefault(); modal.style.display = "block"; };
        closeBtn.onclick = () => { modal.style.display = "none"; msg.innerHTML = ""; };
        window.onclick = (e) => { if (e.target == modal) { modal.style.display = "none"; msg.innerHTML = ""; } };

        form.onsubmit = async (e) => {
            e.preventDefault();
            msg.innerHTML = "Sending...";
            let formData = new FormData(form);
            let res = await fetch("forgotpass.php", { method: "POST", body: formData });
            let data = await res.json();
            msg.innerHTML = data.message;
            msg.style.color = data.status === "success" ? "green" : "red";
        };

        
    </script>
</body>
</html>