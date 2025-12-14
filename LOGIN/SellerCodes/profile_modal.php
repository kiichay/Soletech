<?php
// Debug: Check if required variables exist
if (!isset($profile_img_src)) {
    $profile_img_src = 'images/profile.jpg'; // fallback
    echo "<!-- WARNING: profile_img_src was not set -->";
}
echo "<!-- DEBUG: profile_modal.php is rendering -->";
?>

<head>
</head>

<!-- Profile Modal -->
<div id="profileModal" class="modal-overlay hidden">
    <div class="modal-content profile-modal">
        <div class="modal-header">
            <h2>Account Settings</h2>
            <button class="modal-close" onclick="closeProfileModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="modal-body profile-body">
            <div class="profile-container">
                <!-- Left side - Profile Image and Username -->
                <div class="profile-left">
                    <div class="profile-image-container">
                        <img src="<?= $profile_img_src ?>" alt="Profile" class="profile-image-large" id="profileImageLarge">
                        <button class="change-photo-btn" onclick="document.getElementById('profileImageInput').click()">
                            <i class="fas fa-camera"></i>
                        </button>
                        <input type="file" id="profileImageInput" accept="image/*" style="display: none;" onchange="handleProfileImageChange(event)">
                    </div>
                    <h3 class="profile-username" id="profileUsername"><?= $_SESSION['username'] ?></h3>
                    <p class="profile-contact" id="profileContact">Loading...</p>

                </div>

                <!-- Right side - Profile Information -->
                <div class="profile-right">
                    <div class="profile-info-section">

                        <div class="seller-details" style="margin-bottom: 20px;">
                            <h4 class="seller-name" onclick="window.location.href='seller-my-shop.php'" 
                            style="cursor: pointer; color: #8B4513; text-decoration: underline; font-size: 18px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                            <i class="fas fa-store"></i> View My Shop
                            </h4>
                        </div>
                        
                        <div class="info-group">
                            <label class="info-label">Full Name:</label>
                            <div class="info-value" id="profileFullName">Loading...</div>
                        </div>
                        
                        <div class="info-group">
                            <label class="info-label">Email address:</label>
                            <div class="info-value" id="profileEmail">Loading...</div>
                        </div>
                        
                        <div class="info-group">
                            <label class="info-label">Address:</label>
                            <div class="info-value" id="profileAddress">Loading...</div>
                        </div>
                        
                        <button class="btn btn-primary edit-profile-btn" onclick="openEditProfileModal()">
                            <i class="fas fa-edit"></i> Edit Account
                        </button>
                        <button class="btn btn-info" onclick="window.location.href='seller_logs.php'" style="background-color: #2196F3; border: none; cursor: pointer;">
                            <i class="fas fa-history"></i> View Activity Logs
                        </button>
                        <button class="btn btn-danger deactivate-account-btn" onclick="openDeactivateAccountModal()">
                            <i class="fas fa-user-slash"></i> Deactivate Account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div id="editProfileModal" class="modal-overlay hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Profile</h2>
            <button class="modal-close" onclick="closeEditProfileModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="editProfileForm" class="item-form" onsubmit="handleProfileUpdate(event)">
            <!-- Username Field -->
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" id="editUsername" required class="form-input" minlength="3" maxlength="50">
                <small class="form-hint">Username must be unique</small>
            </div>
            
            <!-- Name Fields -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">First Name</label>
                    <input type="text" id="editFirstName" required class="form-input">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Last Name</label>
                    <input type="text" id="editLastName" required class="form-input">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Middle Initial</label>
                <input type="text" id="editMiddleInitial" maxlength="1" class="form-input" placeholder="Optional">
            </div>
            
            <!-- Contact Information -->
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" id="editEmail" required class="form-input">
            </div>
            
            <div class="form-group">
                <label class="form-label">Contact Number</label>
                <input type="text" id="editContactNumber" required pattern="[0-9]{11}" maxlength="11" class="form-input" placeholder="09XXXXXXXXX">
            </div>
            
            <div class="form-group">
                <label class="form-label">Address</label>
                <textarea id="editAddress" required class="form-input" rows="3"></textarea>
            </div>
            
            <!-- Password Section -->
            <div class="form-section-divider">
                <h3 class="section-title">Change Password (Optional)</h3>
                <p class="section-description">Leave blank if you don't want to change your password</p>
            </div>
            
            <div class="form-group">
                <label class="form-label">Current Password</label>
                <div class="password-input-wrapper">
                    <input type="password" id="editCurrentPassword" class="form-input" placeholder="Enter current password">
                    <button type="button" class="toggle-password" onclick="togglePasswordVisibility('editCurrentPassword')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">New Password</label>
                <div class="password-input-wrapper">
                    <input type="password" id="editNewPassword" class="form-input" minlength="8" placeholder="Enter new password (min. 8 characters)">
                    <button type="button" class="toggle-password" onclick="togglePasswordVisibility('editNewPassword')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <small class="form-hint">Password must be at least 8 characters</small>
            </div>
            
            <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <div class="password-input-wrapper">
                    <input type="password" id="editConfirmPassword" class="form-input" placeholder="Confirm new password">
                    <button type="button" class="toggle-password" onclick="togglePasswordVisibility('editConfirmPassword')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeEditProfileModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Deactivate Account Confirmation Modal -->
<div id="deactivateAccountModal" class="modal-overlay hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Deactivate Account</h2>
            <button class="modal-close" onclick="closeDeactivateAccountModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="deactivateAccountForm" onsubmit="confirmDeactivateAccount(event)">
            <div class="modal-body">
                <p style="margin-bottom: 20px; color: #d32f2f; font-weight: 500;">
                    <i class="fas fa-exclamation-triangle"></i> 
                    Are you sure you want to deactivate your account?
                </p>
                
                <div class="form-group">
                    <label class="form-label">Enter your password to confirm:</label>
                    <div class="password-input-wrapper">
                        <input 
                            type="password" 
                            id="deactivatePassword" 
                            class="form-input" 
                            placeholder="Enter your password" 
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="toggle-password" onclick="togglePasswordVisibility('deactivatePassword')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeDeactivateAccountModal()">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-user-slash"></i> Deactivate Account
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="/LOGIN/BUYER/src/scripts/buyer-products.js"></script>