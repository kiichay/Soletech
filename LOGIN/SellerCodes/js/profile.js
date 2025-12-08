// Profile Modal Functions
function openProfileModal() {
    console.log('openProfileModal called');
    
    const modal = document.getElementById('profileModal');
    
    if (!modal) {
        console.error('Profile modal not found!');
        alert('Profile modal element not found. Please check if profile_modal.php is included.');
        return;
    }
    
    console.log('Opening profile modal');
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Load profile data
    loadProfileData();
}

function closeProfileModal() {
    console.log('closeProfileModal called');
    
    const modal = document.getElementById('profileModal');
    if (!modal) return;
    
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

function openEditProfileModal() {
    console.log('openEditProfileModal called');
    
    closeProfileModal();
    
    const modal = document.getElementById('editProfileModal');
    if (!modal) {
        console.error('Edit profile modal not found!');
        return;
    }
    
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Load current data into edit form
    loadEditFormData();
}

function closeEditProfileModal() {
    console.log('closeEditProfileModal called');
    
    const modal = document.getElementById('editProfileModal');
    if (!modal) return;
    
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

// Password visibility toggle
function togglePasswordVisibility(inputId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    const button = input.parentElement.querySelector('.toggle-password i');
    if (!button) return;
    
    if (input.type === 'password') {
        input.type = 'text';
        button.classList.remove('fa-eye');
        button.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        button.classList.remove('fa-eye-slash');
        button.classList.add('fa-eye');
    }
}

// Load profile data from server
function loadProfileData() {
    console.log('Loading profile data...');
    
    // Show loading state
    const elements = ['profileUsernameDisplay', 'profileFullName', 'profileEmail', 'profileContactNumber', 'profileAddress'];
    elements.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.textContent = 'Loading...';
    });
    
    fetch('get_profile.php')
        .then(response => {
            console.log('Profile response status:', response.status);
            return response.json();
        })
        .then(result => {
            console.log('Profile data received:', result);
            
            if (result.success) {
                const data = result.data;
                
                // Update username displays
                const usernameEl = document.getElementById('profileUsername');
                if (usernameEl) usernameEl.textContent = data.seller_username;
                
                const usernameDisplayEl = document.getElementById('profileUsernameDisplay');
                if (usernameDisplayEl) usernameDisplayEl.textContent = data.seller_username;
                
                const contactEl = document.getElementById('profileContact');
                if (contactEl) contactEl.textContent = data.seller_contactnumber;
                
                // Full name
                const middleInitial = data.seller_middleInitial ? data.seller_middleInitial + '. ' : '';
                const fullName = `${data.seller_firstname} ${middleInitial}${data.seller_lastname}`;
                const fullNameEl = document.getElementById('profileFullName');
                if (fullNameEl) fullNameEl.textContent = fullName;
                
                // Other info
                const emailEl = document.getElementById('profileEmail');
                if (emailEl) emailEl.textContent = data.seller_email;
                
                const contactNumberEl = document.getElementById('profileContactNumber');
                if (contactNumberEl) contactNumberEl.textContent = data.seller_contactnumber;
                
                const addressEl = document.getElementById('profileAddress');
                if (addressEl) addressEl.textContent = data.seller_address;
                
                // Update profile image
                if (data.seller_profileImage) {
                    const imgEl = document.getElementById('profileImageLarge');
                    if (imgEl) imgEl.src = data.seller_profileImage;
                }
                
                console.log('Profile data loaded successfully');
            } else {
                console.error('Failed to load profile:', result.error);
                showNotification('Failed to load profile data: ' + (result.error || 'Unknown error'), 'error');
            }
        })
        .catch(error => {
            console.error('Error loading profile:', error);
            showNotification('Error loading profile data. Check console for details.', 'error');
        });
}

// Load data into edit form
function loadEditFormData() {
    console.log('Loading edit form data...');
    
    fetch('get_profile.php')
        .then(response => response.json())
        .then(result => {
            console.log('Edit form data received:', result);
            
            if (result.success) {
                const data = result.data;
                
                const username = document.getElementById('editUsername');
                if (username) username.value = data.seller_username;
                
                const firstName = document.getElementById('editFirstName');
                if (firstName) firstName.value = data.seller_firstname;
                
                const lastName = document.getElementById('editLastName');
                if (lastName) lastName.value = data.seller_lastname;
                
                const middleInitial = document.getElementById('editMiddleInitial');
                if (middleInitial) middleInitial.value = data.seller_middleInitial || '';
                
                const email = document.getElementById('editEmail');
                if (email) email.value = data.seller_email;
                
                const contactNumber = document.getElementById('editContactNumber');
                if (contactNumber) contactNumber.value = data.seller_contactnumber;
                
                const address = document.getElementById('editAddress');
                if (address) address.value = data.seller_address;
                
                // Clear password fields
                const currentPassword = document.getElementById('editCurrentPassword');
                if (currentPassword) currentPassword.value = '';
                
                const newPassword = document.getElementById('editNewPassword');
                if (newPassword) newPassword.value = '';
                
                const confirmPassword = document.getElementById('editConfirmPassword');
                if (confirmPassword) confirmPassword.value = '';
                
                console.log('Edit form loaded successfully');
            } else {
                console.error('Failed to load edit form data:', result.error);
                showNotification('Failed to load profile data: ' + (result.error || 'Unknown error'), 'error');
            }
        })
        .catch(error => {
            console.error('Error loading edit form:', error);
            showNotification('Error loading profile data', 'error');
        });
}

// Handle profile update
function handleProfileUpdate(event) {
    event.preventDefault();
    console.log('Handling profile update...');
    
    // Get password field elements
    const currentPasswordEl = document.getElementById('editCurrentPassword');
    const newPasswordEl = document.getElementById('editNewPassword');
    const confirmPasswordEl = document.getElementById('editConfirmPassword');
    
    // Get trimmed values, handle null/undefined
    const currentPassword = currentPasswordEl ? currentPasswordEl.value.trim() : '';
    const newPassword = newPasswordEl ? newPasswordEl.value.trim() : '';
    const confirmPassword = confirmPasswordEl ? confirmPasswordEl.value.trim() : '';
    
    console.log('Password fields:', {
        current: currentPassword ? '***filled***' : 'empty',
        new: newPassword ? '***filled***' : 'empty',
        confirm: confirmPassword ? '***filled***' : 'empty'
    });
    
    // Validate password fields if any is filled
    if (currentPassword || newPassword || confirmPassword) {
        if (!currentPassword) {
            showNotification('Please enter your current password to change it', 'error');
            return;
        }
        if (!newPassword) {
            showNotification('Please enter a new password', 'error');
            return;
        }
        if (newPassword.length < 8) {
            showNotification('New password must be at least 8 characters', 'error');
            return;
        }
        if (newPassword !== confirmPassword) {
            showNotification('New passwords do not match', 'error');
            return;
        }
    }
    
    // Build form data object - FIXED: Only include passwords if they're filled
    const formData = {
        username: document.getElementById('editUsername').value.trim(),
        firstname: document.getElementById('editFirstName').value.trim(),
        lastname: document.getElementById('editLastName').value.trim(),
        middleInitial: document.getElementById('editMiddleInitial').value.trim(),
        email: document.getElementById('editEmail').value.trim(),
        contactNumber: document.getElementById('editContactNumber').value.trim(),
        address: document.getElementById('editAddress').value.trim()
    };
    
    // Only add password fields if BOTH are filled (not empty after trim)
    if (currentPassword.length > 0 && newPassword.length > 0) {
        formData.currentPassword = currentPassword;
        formData.newPassword = newPassword;
        console.log('Including password change in update');
    } else {
        console.log('NOT including password fields - updating profile only');
    }
    
    console.log('Submitting profile data (passwords hidden):', {
        ...formData,
        currentPassword: formData.currentPassword ? '***hidden***' : undefined,
        newPassword: formData.newPassword ? '***hidden***' : undefined
    });
    
    // Show loading state
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    fetch('update_profile.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(formData)
    })
    .then(response => {
        console.log('Update response status:', response.status);
        return response.json();
    })
    .then(result => {
        console.log('Update result:', result);
        
        if (result.success) {
            showNotification('Profile updated successfully!', 'success');
            closeEditProfileModal();
            
            // Reload profile data
            setTimeout(() => {
                openProfileModal();
            }, 500);
        } else {
            showNotification(result.error || 'Failed to update profile', 'error');
        }
    })
    .catch(error => {
        console.error('Error updating profile:', error);
        showNotification('Error updating profile. Check console for details.', 'error');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

// Handle profile image change
function handleProfileImageChange(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    console.log('Profile image selected:', file.name, file.type, file.size);
    
    // Validate file type
    if (!file.type.match('image.*')) {
        showNotification('Please select an image file', 'error');
        return;
    }
    
    // Validate file size (5MB max)
    if (file.size > 5 * 1024 * 1024) {
        showNotification('Image size must be less than 5MB', 'error');
        return;
    }
    
    // Show loading
    showNotification('Uploading image...', 'info');
    
    const formData = new FormData();
    formData.append('profile_image', file);
    
    fetch('upload_profile_image.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Image upload response status:', response.status);
        return response.json();
    })
    .then(result => {
        console.log('Image upload result:', result);
        
        if (result.success) {
            showNotification('Profile image updated successfully!', 'success');
            
            // Wait a moment then reload profile data from server
            setTimeout(() => {
                console.log('Fetching updated profile data...');
                
                // Fetch the latest profile data which will update the session
                fetch('get_profile.php')
                    .then(response => response.json())
                    .then(profileResult => {
                        if (profileResult.success) {
                            const timestamp = Date.now();
                            const newImagePath = profileResult.data.seller_profileImage + '?t=' + timestamp;
                            
                            console.log('New profile image path:', newImagePath);
                            
                            // Update ALL profile images on the page
                            let updatedCount = 0;
                            
                            document.querySelectorAll('img').forEach(img => {
                                const src = img.src || '';
                                const alt = img.alt || '';
                                const className = img.className || '';
                                const id = img.id || '';
                                
                                // Check if it's likely a profile image
                                const isProfileImage = 
                                    src.includes('uploads/profile_') ||
                                    src.includes('seller_profileImage') ||
                                    src.includes('images/profile') ||
                                    className.toLowerCase().includes('profile') ||
                                    alt.toLowerCase().includes('profile') ||
                                    id.toLowerCase().includes('profile');
                                
                                if (isProfileImage) {
                                    img.src = newImagePath;
                                    updatedCount++;
                                    console.log('✓ Updated profile image:', {
                                        id: id || '(no id)',
                                        class: className || '(no class)',
                                        alt: alt || '(no alt)'
                                    });
                                }
                            });
                            
                            console.log(`Total profile images updated: ${updatedCount}`);
                            
                            // Also update the modal image specifically
                            const imgLarge = document.getElementById('profileImageLarge');
                            if (imgLarge) {
                                imgLarge.src = newImagePath;
                                console.log('✓ Updated large modal image');
                            }
                            
                            // Reload profile data display
                            if (typeof loadProfileData === 'function') {
                                loadProfileData();
                            }
                        } else {
                            console.error('Failed to fetch updated profile:', profileResult.error);
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching profile:', error);
                    });
            }, 500); // Small delay to ensure database is updated
            
        } else {
            showNotification(result.error || 'Failed to upload image', 'error');
        }
    })
    .catch(error => {
        console.error('Error uploading image:', error);
        showNotification('Error uploading image. Check console for details.', 'error');
    });
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('Profile.js loaded and ready');
    console.log('Profile modal element exists:', !!document.getElementById('profileModal'));
    console.log('Edit profile modal element exists:', !!document.getElementById('editProfileModal'));
});

// Deactivate Account Functions
function openDeactivateAccountModal() {
    console.log('Opening deactivate account modal');
    
    // Close profile modal first
    closeProfileModal();
    
    const modal = document.getElementById('deactivateAccountModal');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        
        // Clear password field
        const passwordField = document.getElementById('deactivatePassword');
        if (passwordField) {
            passwordField.value = '';
        }
    }
}

function closeDeactivateAccountModal() {
    console.log('Closing deactivate account modal');
    
    const modal = document.getElementById('deactivateAccountModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = '';
        
        // Clear password field
        const passwordField = document.getElementById('deactivatePassword');
        if (passwordField) {
            passwordField.value = '';
        }
    }
}

function confirmDeactivateAccount(event) {
    event.preventDefault();
    console.log('Confirming account deactivation...');
    
    const passwordField = document.getElementById('deactivatePassword');
    const password = passwordField ? passwordField.value.trim() : '';
    
    if (!password) {
        showNotification('Please enter your password', 'error');
        return;
    }
    
    // Get submit button
    const form = event.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    
    // Disable button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deactivating...';
    
    // Send deactivation request
    fetch('deactivate_account.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ password: password })
        })
        .then(response => {
        console.log('Deactivation response status:', response.status);
        return response.text(); // Change from .json() to .text() to see the raw response
        })
        .then(result => {
        console.log('Deactivation raw result:', result); // Log raw response
        try {
            const jsonResult = JSON.parse(result); // Try parsing the response as JSON
            console.log('Deactivation result:', jsonResult);
            if (jsonResult.success) {
            alert(jsonResult.message || 'Your account has been deactivated. You can reactivate it by logging in at any time.');
            window.location.href = '/LOGIN/login.php';
            } else {
            showNotification(jsonResult.error || 'Failed to deactivate account', 'error');
            }
        } catch (error) {
            console.error('Error parsing JSON:', error);
            showNotification('Failed to parse server response. Please check the server or try again later.', 'error');
        }
        })
        .catch(error => {
        console.error('Error deactivating account:', error);
        showNotification('Error deactivating account. Please try again.', 'error');
    });

}

// Add notification helper if not exists
function showNotification(message, type = 'info') {
    // Check if notification function exists
    if (typeof window.showNotification === 'function') {
        window.showNotification(message, type);
        return;
    }
    
    // Fallback to alert
    alert(message);
}