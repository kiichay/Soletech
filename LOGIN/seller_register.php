<?php
session_start();
include '../API/log_activity.php';
$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
$tempRegistration = $_SESSION['temp_registration'] ?? null;

// Read and clear the "show once" flag so the modal only appears immediately after temp_registration.php sets it.
// Note: we keep $_SESSION['temp_registration'] so verification can still use it.
$showVerify = $_SESSION['show_verify_modal'] ?? false;
unset($_SESSION['show_verify_modal']);

unset($_SESSION['errors'], $_SESSION['old']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create New Seller Account</title>
  <link rel="stylesheet" href="seller_register.css">
</head>

<body>
  <div class="main-container">
    <div class="branding-container">
      <img src="images/logo.png" alt="Carcar Logo" class="logo">
      <p>Ato kini dire sa Carcar. Palit para walay mahay. SoleTech Carcar sapatosan.</p>
      <img src="images/registersandal.png" alt="Sandals" class="product-image">
    </div>

    <div class="form-container">
      <h2>Create New Seller Account</h2>

      <form id="registerForm" action="seller_register_process.php" method="post" enctype="multipart/form-data">
        <div class="form-columns">
          <div class="form-column">
            <label for="firstname">First name :</label>
            <input type="text" id="firstname" name="firstname" value="<?= htmlspecialchars($old['firstname'] ?? '') ?>" placeholder="Enter firstname"required>

            <label for="lastname">Lastname :</label>
            <input type="text" id="lastname" name="lastname" value="<?= htmlspecialchars($old['lastname'] ?? '') ?>" placeholder="Enter lastname" required>

            <label for="middleinitial">M.I :</label>
            <input type="text" id="middleinitial" name="middleinitial" maxlength="1" value="<?= htmlspecialchars($old['middleinitial'] ?? '') ?>" placeholder="Enter middle initial (optional)">

            <label for="address">
              Address : <span class="example-text">(e.g., House No., Street, Barangay, City, Province, ZIP Code)</span>
            </label>
            <input type="text" id="address" name="address" value="<?= htmlspecialchars($old['address'] ?? '') ?>" placeholder="Enter complete address" required>

            <label>Upload file</label>
            <div class="file-upload-wrapper">
              <input type="file" id="document" name="document" required>
              <label for="document" class="file-upload-button" id="file-chosen">No file chosen</label>
            </div>
            <p class="upload-note">Please upload a valid file to verify legitimacy <strong>(required)</strong>.</p>
          </div>

          <div class="form-column">
            <label for="photo" class="photo-upload-label">
              <div class="photo-upload-box">
                <img id="photo-preview" src="#" alt="Preview" style="display:none;width:100%;height:100%;object-fit:cover;border-radius:12px;">
                <div id="photo-placeholder">
                  <svg width="48" height="48" viewBox="0 0 24 24" fill="none">
                    <path d="M12 12C14.21 12 16 10.21 16 8C16 5.79 14.21 4 12 4C9.79 4 8 5.79 8 8C8 10.21 9.79 12 12 12ZM12 14C9.33 14 4 15.34 4 18V20H20V18C20 15.34 14.67 14 12 14Z" fill="#9e9e9e" />
                  </svg>
                  <span>Upload photo (optional)</span>
                </div>
              </div>
            </label>
            <input type="file" id="photo" name="photo" accept="image/*">

            <label for="contactnumber">Contact No. :</label>
            <input type="text" id="contactnumber" name="contactnumber" value="<?= htmlspecialchars($old['contactnumber'] ?? '') ?>" placeholder="Enter contact number" required>

            <label for="username">Username :</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($old['username'] ?? '') ?>" placeholder="Enter email username" required>

            <label for="password">Password :</label>
            <input type="password" id="password" name="password" placeholder="Enter password" required>

            <label for="email">Email Address :</label>
            <input type="text" id="email" name="email" placeholder="Enter email address" required>

          </div>
        </div>
        <button type="submit">Signup</button>
        <p class="login-link">Have an account? <a href="login.php">Login</a></p>
      </form>

      <!-- Verification Modal -->
      <div id="verifyModal" class="modal" style="display:none;">
        <div class="modal-content">
          <h2>Enter Verification Code</h2>
          <p>We sent a code to your email. Enter it below to complete registration:</p>
          <input type="text" id="verification_code" maxlength="6" placeholder="6-digit code">
          <button id="verifyBtn">Verify & Complete Registration</button>
          <div id="verifyError" style="color:red;margin-top:10px;"></div>
        </div>
      </div>

      <style>
        .modal {
          position: fixed;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          display: flex;
          justify-content: center;
          align-items: center;
          background: rgba(0, 0, 0, 0.6);
          z-index: 1000;
        }

        .modal-content {
          background: #fff;
          padding: 2rem;
          border-radius: 12px;
          max-width: 400px;
          width: 90%;
          text-align: center;
        }

        .modal-content h2,
        p {
          color: black;
        }
      </style>

    </div>
  </div>

  <script>
    <?php if ($showVerify): ?>
      // Show verification modal once after temp_registration.php sets the flag
      document.getElementById('verifyModal').style.display = 'flex';
    <?php endif; ?>

    document.getElementById('verifyBtn')?.addEventListener('click', function() {
      const code = document.getElementById('verification_code').value.trim();
      const errorDiv = document.getElementById('verifyError');
      errorDiv.textContent = '';

      if (!code) {
        errorDiv.textContent = 'Enter the verification code.';
        return;
      }

      // POST to the actual verification endpoint (ensure filename matches)
      fetch('verify_code_process.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          credentials: 'same-origin', // ensure session cookie is included
          body: 'code=' + encodeURIComponent(code)
        })
        .then(async res => {
          const text = await res.text();
          let data;
          try {
            data = JSON.parse(text);
          } catch (e) {
            console.error('Server returned non-JSON response:', text);
            errorDiv.textContent = 'Server error. Check console/network for details.';
            return;
          }
          console.log('verify response', data); // helpful for debugging

          if (data.success) {
            alert(data.message || 'Verified');
            window.location.href = 'login.php';
          } else {
            errorDiv.textContent = data.message || 'Invalid code.';
          }
        })
        .catch(err => {
          console.error('Verify request failed', err);
          errorDiv.textContent = 'Error verifying code. Check console/network.';
        });
    });

    // === Profile photo preview
    const photoInput = document.getElementById("photo");
    const photoPreview = document.getElementById("photo-preview");
    const photoPlaceholder = document.getElementById("photo-placeholder");
    photoInput.addEventListener("change", e => {
      const file = e.target.files[0];
      if (file) {
        const allowed = ["image/jpeg", "image/png", "image/gif", "image/webp", "image/bmp"];
        if (!allowed.includes(file.type)) {
          e.target.setCustomValidity("Only image files are allowed (JPG, PNG, GIF, WEBP, BMP).");
          e.target.reportValidity();
          e.target.value = "";
          photoPreview.style.display = "none";
          photoPlaceholder.style.display = "flex";
          return;
        }
        e.target.setCustomValidity("");
        const reader = new FileReader();
        reader.onload = ev => {
          photoPreview.src = ev.target.result;
          photoPreview.style.display = "block";
          photoPlaceholder.style.display = "none";
        };
        reader.readAsDataURL(file);
      } else {
        photoPreview.style.display = "none";
        photoPlaceholder.style.display = "flex";
      }
    });

    // === File chosen label ===
    document.getElementById("document").addEventListener("change", e => {
      const fileChosen = document.getElementById("file-chosen");
      fileChosen.textContent = e.target.files.length > 0 ? e.target.files[0].name : "No file chosen";
    });

    // === Client-side validation for contact number ===
    const contactInput = document.getElementById("contactnumber");
    contactInput.addEventListener("input", () => {
      if (contactInput.value !== "" && !/^[0-9]+$/.test(contactInput.value)) {
        contactInput.setCustomValidity("Contact number must contain only digits.");
      } else {
        contactInput.setCustomValidity("");
      }
    });

    // === Inject PHP validation errors ===
    const errors = <?= json_encode($errors) ?>;
    for (const [field, msg] of Object.entries(errors)) {
      const input = document.getElementById(field);
      if (input) {
        input.setCustomValidity(msg);
        input.reportValidity();
        input.addEventListener("input", () => input.setCustomValidity(""));
        input.addEventListener("change", () => input.setCustomValidity(""));
      }
    }
  </script>
</body>

</html>