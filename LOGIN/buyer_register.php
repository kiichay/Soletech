<?php
session_start();
include '../API/log_activity.php';
// Get errors and old values if available
$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? [];

// Clear errors/old after using
unset($_SESSION['errors'], $_SESSION['old']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create New Buyer Account</title>
  <link rel="stylesheet" type="text/css" href="buyer_register.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
  <div class="main-container">
    <div class="form-container">
      <h2>Create Buyer New Account</h2>
      <form id="registerForm" action="buyer_register_process.php" method="post" enctype="multipart/form-data">
        <div class="form-columns">
          <div class="form-column">
            <label for="firstname">First name :</label>
            <input type="text" id="firstname" name="firstname" placeholder="Enter first name" 
                   value="<?= htmlspecialchars($old['firstname'] ?? '') ?>" required>

            <label for="lastname">Lastname :</label>
            <input type="text" id="lastname" name="lastname" placeholder="Enter lastname" 
                   value="<?= htmlspecialchars($old['lastname'] ?? '') ?>" required>

            <label for="middleinitial">M.I :</label>
            <input type="text" id="middleinitial" name="middleinitial" placeholder="Enter M.I" maxlength="1" 
                   value="<?= htmlspecialchars($old['middleinitial'] ?? '') ?>">

            <label for="contactnumber">Contact No. :</label>
            <input type="text" id="contactnumber" name="contactnumber" placeholder="Enter contact no." required
                   value="<?= htmlspecialchars($old['contactnumber'] ?? '') ?>">
            
            <label for="address">
              Address : <span class="example-text">(e.g., House No., Street, Barangay, City, Province, ZIP Code)</span>
            </label>
            <input type="text" id="address" name="address" placeholder="Enter complete address" required
                   value="<?= htmlspecialchars($old['address'] ?? '') ?>">
          </div>

          <div class="form-column">
            <label for="photo-upload" class="photo-upload-label">
              <div class="photo-upload-box">
                <img id="photo-preview" src="#" alt="Preview" style="display:none; width:100%; height:100%; object-fit:cover; border-radius:12px;">
                <div id="photo-placeholder">
                  <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 12C14.21 12 16 10.21 16 8C16 5.79 14.21 4 12 4C9.79 4 8 5.79 8 8C8 10.21 9.79 12 12 12ZM12 14C9.33 14 4 15.34 4 18V20H20V18C20 15.34 14.67 14 12 14Z" fill="#9e9e9e"/>
                  </svg>
                  <span>Upload photo</span>
                </div>
              </div>
            </label>
            <input type="file" id="photo-upload" name="photo" accept="image/*">

            <label for="username">Username :</label>
            <input type="text" id="username" name="username" placeholder="Enter username" required
                   value="<?= htmlspecialchars($old['username'] ?? '') ?>">

            <label for="password">Password :</label>
            <input type="password" id="password" name="password" placeholder="Enter password" required>

            <label for="email">Email Address :</label>
            <input type="text" id="email" name="email" placeholder="Enter email address" required>
          </div>


        </div>

        <button type="submit">Signup</button>
        <p class="login-link">Have an account? <a href="login.php">Login</a></p>
      </form>
    </div>

    <div class="branding-container">
      <img src="images/logo.png" alt="Soletech Carcar Logo" class="logo">
      <p>Ato kini dire sa Carcar. Palit para walay mahay. SoleTech Carcar sapatosan.</p>
      <img src="images/registersandal.png" alt="Sandals" class="product-image">
    </div>
  </div>

  <script>
    // === Live Photo Preview ===
    const photoUpload = document.getElementById("photo-upload");
    const photoPreview = document.getElementById("photo-preview");
    const photoPlaceholder = document.getElementById("photo-placeholder");

    photoUpload.addEventListener("change", function(event) {
      const file = event.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          photoPreview.src = e.target.result;
          photoPreview.style.display = "block";
          photoPlaceholder.style.display = "none";
        }
        reader.readAsDataURL(file);
      } else {
        photoPreview.style.display = "none";
        photoPlaceholder.style.display = "flex";
      }
    });

    // === NEW: Live Client-Side Validation for Contact Number ===
    const contactInput = document.getElementById("contactnumber");
    contactInput.addEventListener("input", () => {
      // This regex checks if the value contains anything other than digits.
      if (!/^[0-9]*$/.test(contactInput.value)) {
        contactInput.setCustomValidity("Contact number must contain only digits.");
        contactInput.reportValidity(); // This shows the bubble immediately
      } else {
        contactInput.setCustomValidity("");
      }
    });

    //  IMPROVED: Inject All PHP Validation Errors ===
    const errors = <?= json_encode($errors) ?>;
    for (const [field, msg] of Object.entries(errors)) {
      const input = document.getElementById(field);
      if (input) {
        input.setCustomValidity(msg);
        input.reportValidity(); // Show the bubble for errors from the server
        // Add a listener to clear the error once the user starts typing
        input.addEventListener("input", () => input.setCustomValidity(""));
      }
    }
  </script>
</body>
</html>