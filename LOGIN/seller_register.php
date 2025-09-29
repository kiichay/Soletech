<?php
session_start();
// We ONLY get errors and old data for this page, not the success message.
$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']); // We also stop unsetting the success message here.
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create New Seller Account</title>
  <link rel="stylesheet" type="text/css" href="seller_register.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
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
            <input type="text" id="firstname" name="firstname" value="<?= htmlspecialchars($old['firstname'] ?? '') ?>" required>

            <label for="lastname">Lastname :</label>
            <input type="text" id="lastname" name="lastname" value="<?= htmlspecialchars($old['lastname'] ?? '') ?>" required>

            <label for="middleinitial">M.I :</label>
            <input type="text" id="middleinitial" name="middleinitial" maxlength="1" value="<?= htmlspecialchars($old['middleinitial'] ?? '') ?>">

            <label for="address">Address :</label>
            <input type="text" id="address" name="address" value="<?= htmlspecialchars($old['address'] ?? '') ?>" required>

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
                    <path d="M12 12C14.21 12 16 10.21 16 8C16 5.79 14.21 4 12 4C9.79 4 8 5.79 8 8C8 10.21 9.79 12 12 12ZM12 14C9.33 14 4 15.34 4 18V20H20V18C20 15.34 14.67 14 12 14Z" fill="#9e9e9e"/>
                  </svg>
                  <span>Upload photo (optional)</span>
                </div>
              </div>
            </label>
            <input type="file" id="photo" name="photo" accept="image/*">

            <label for="contactnumber">Contact No. :</label>
            <input type="text" id="contactnumber" name="contactnumber" value="<?= htmlspecialchars($old['contactnumber'] ?? '') ?>" required>

            <label for="username">Username :</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($old['username'] ?? '') ?>" required>

            <label for="password">Password :</label>
            <input type="password" id="password" name="password" required>

            <label for="email">Email Address :</label>
            <input type="text" id="email" name="email" placeholder="Enter email address" required>

          </div>
        </div>
        <button type="submit">Signup</button>
        <p class="login-link">Have an account? <a href="login.php">Login</a></p>
      </form>
    </div>
  </div>

  <script>
    // === Profile photo preview ===
    const photoInput = document.getElementById("photo");
    const photoPreview = document.getElementById("photo-preview");
    const photoPlaceholder = document.getElementById("photo-placeholder");
    photoInput.addEventListener("change", e => {
      const file = e.target.files[0];
      if (file) {
        const allowed = ["image/jpeg","image/png","image/gif","image/webp","image/bmp"];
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