<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Account</title>
    <link rel="stylesheet" type="text/css" href="seller_register.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main-container">
        <!-- Branding Section -->
        <div class="branding-container">
            
            <img src="images/logo.png" alt="Carcar Logo" class="logo">
            <p>Ato kini dire sa Carcar. Palit para walay mahay. SoleTech Carcar sapatosan.</p>
            
            <img src="images/registersandal.png" alt="Sandals" class="product-image">
        </div>

        <!-- Form Section -->
        <div class="form-container">
            <h2>Create New Account</h2>
            <form action="seller_register_process.php" method="post" enctype="multipart/form-data">
                <div class="form-columns">
                    <!-- Left Column -->
                    <div class="form-column">
                        <label for="firstname">First name :</label>
                        <input type="text" id="firstname" name="firstname" placeholder="Enter first name" required>

                        <label for="lastname">Lastname :</label>
                        <input type="text" id="lastname" name="lastname" placeholder="Enter lastname" required>

                        <label for="middleinitial">M.I :</label>
                        <input type="text" id="middleinitial" name="middleinitial" placeholder="Enter M.I" maxlength="1">
                        
                        <label for="address">Address :</label>
                        <input type="text" id="address" name="address" placeholder="Enter address" required>

                        <!-- Custom File Upload -->
                        <label>Upload file</label>
                        <div class="file-upload-wrapper">
                            <input type="file" id="document" name="document" required onchange="updateFileName(this)">
                            <label for="document" class="file-upload-button" id="file-chosen">No file chosen</label>
                        </div>
                        <p class="upload-note">"Please upload a valid file to verify legitimacy (e.g., ID, certificate, or official document)."</p>
                    </div>

                    <!-- Right Column -->
                    <div class="form-column">
                        <label for="photo-upload" class="photo-upload-label">
                            <div class="photo-upload-box">
                                <!-- User Icon SVG -->
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12 12C14.21 12 16 10.21 16 8C16 5.79 14.21 4 12 4C9.79 4 8 5.79 8 8C8 10.21 9.79 12 12 12ZM12 14C9.33 14 4 15.34 4 18V20H20V18C20 15.34 14.67 14 12 14Z" fill="#9e9e9e"/>
                                </svg>
                                <span>Upload photo</span>
                            </div>
                        </label>
                        <input type="file" id="photo-upload" name="photo" accept="image/*">
                        
                        <label for="contactnumber">Contact No. :</label>
                        <input type="text" id="contactnumber" name="contactnumber" placeholder="Enter contact no." required>

                        <label for="username">Username :</label>
                        <input type="text" id="username" name="username" placeholder="Enter username" required>

                        <label for="password">Password :</label>
                        <input type="password" id="password" name="password" placeholder="Enter password" required>
                    </div>
                </div>

                <button type="submit">Signup</button>
                <p class="login-link">Have an account? <a href="login.php">Login</a></p>
            </form>
        </div>
    </div>

    <script>
        function updateFileName(input) {
            const fileChosen = document.getElementById('file-chosen');
            if (input.files.length > 0) {
                fileChosen.textContent = input.files[0].name;
            } else {
                fileChosen.textContent = 'No file chosen';
            }
        }
    </script>
</body>
</html>
