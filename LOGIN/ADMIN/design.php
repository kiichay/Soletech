<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$admin = $_SESSION["user_id"];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Items</title>
    <link rel="stylesheet" href="css/design.css">
    <link rel="stylesheet" href="/LOGIN/SellerCodes/css/sidebar.css">
    <link rel="stylesheet" href="/LOGIN/SellerCodes/css/myitems.css">
    <link rel="stylesheet" href="/LOGIN/SellerCodes/css/inventory.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <?php include './sidebar.php'; ?>
    <div class="bar-home">
        <h1>Users</h1>
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Search users..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" onkeyup="filterUsers()">
            <i class="fa fa-search"></i>
        </div>
        <div class="admin-profile">
            <i class="fa fa-user-circle-o"></i>
            <!-- <span><php echo htmlspecialchars($admin_username); ?></span> -->
        </div>
    </div>

    <div class="app-container">
        <button class="add-item-btn" onclick="openAddItemModal()">
            <i class="fas fa-plus"></i>
            ADD ITEM
        </button>

        <main class="main-content">
            <div class="content-container">
                <!-- Add Item Modal -->
                <div id="addItemModal" class="modal-overlay hidden">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2>Add New Item</h2>
                            <button class="modal-close" onclick="closeAddItemModal()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <form method="POST" enctype="multipart/form-data" id="addItemForm" class="item-form">
                            <input type="hidden" name="action" value="add_item">

                            <div class="form-group">
                                <label class="form-label">Item Name</label>
                                <input type="text" name="name" required class="form-input" placeholder="Enter item name">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="description" rows="3" class="form-input" placeholder="Description of the item..."></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Materials</label>
                                <textarea name="material" rows="3" class="form-input" placeholder="Materials used in the item..."></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Category</label>
                                    <select name="category" required class="form-select">
                                        <option value="">Select category...</option>
                                        <option value="men">Men</option>
                                        <option value="women">Women</option>
                                        <option value="kids">Kids</option>
                                        <option value="unisex">Unisex</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Type</label>
                                    <select name="type" required class="form-select">
                                        <option value="">Select type...</option>
                                        <option value="Sandals">Sandals</option>
                                        <option value="Sneakers">Sneakers</option>
                                        <option value="Loafers">Loafers</option>
                                        <option value="Slip-ons">Slip-ons</option>
                                        <option value="Espadrilles">Espadrilles</option>
                                        <option value="Flats">Flats</option>
                                        <option value="Slides">Slides</option>
                                        <option value="Clogs">Clogs</option>
                                        <option value="Heeled shoes">Heeled shoes</option>
                                        <option value="Moccasins">Moccasins</option>
                                        <option value="Boots">Boots</option>
                                        <option value="Peep toes">Peep toes</option>
                                        <option value="Formal shoes">Formal shoes</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Upload Images</label>
                                <div class="upload-area" onclick="document.getElementById('imageInput').click()">
                                    <input type="file" name="images[]" multiple accept="image/*" id="imageInput" style="display: none;">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Click to upload images</p>
                                    <small>Up to 9 images allowed</small>
                                </div>
                                <div id="imagePreview" class="image-preview"></div>
                            </div>

                            <div class="form-actions">
                                <button type="button" class="btn btn-secondary" onclick="closeAddItemModal()">Cancel</button>
                                <button type="submit" class="btn btn-primary">Create Item</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>

</body>
<script>
    function openAddItemModal() {
        const modal = document.getElementById('addItemModal');
        if (!modal) return;

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        // Focus on first input
        const firstInput = modal.querySelector('input[type="text"]');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }

        console.log('Add item modal opened');
    }

    function closeAddItemModal() {
        const modal = document.getElementById('addItemModal');
        if (!modal) return;

        modal.classList.add('hidden');
        document.body.style.overflow = '';

        resetForm();
        console.log('Add item modal closed');
    }

    function openItemDetailsModal(itemId) {
        fetch(`get_item.php?shoe_id=${itemId}`)
            .then(res => {
                if (!res.ok) {
                    throw new Error(`HTTP error! Status: ${res.status}`);
                }
                return res.json();
            })
            .then(data => {
                populateItemDetailsModal(data);
                const modal = document.getElementById('itemDetailsModal');
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                currentModalItemId = itemId;
            })
            .catch(err => {
                console.error('Error fetching item details:', err);
                showNotification('Failed to load item details. Please try again.', 'error');
            });
    }

    function populateItemDetailsModal(item) {
        // Set basic info
        document.getElementById('modalItemTitle').textContent = item.shoe_name;
        document.getElementById('modalItemName').textContent = item.shoe_name;
        document.getElementById('modalDescription').textContent = item.shoe_description || 'No description available';
        document.getElementById('modalMaterials').textContent = item.shoe_material || 'No materials specified';

        // Set status badge
        const statusBadge = document.getElementById('modalItemStatus');
        statusBadge.textContent = item.shoe_status;
        statusBadge.className = `item-status-badge status-${item.shoe_status.toLowerCase()}`;

        // Set price info
        const originalPrice = parseFloat(item.shoe_price);
        const salePercentage = parseFloat(item.shoe_sale) || 0;

        // Calculation for sale price
        if (salePercentage > 0) {
            const discountAmount = originalPrice * (salePercentage / 100);
            const finalPrice = originalPrice - discountAmount;

            document.getElementById('modalItemPrice').textContent = `₱${Math.round(finalPrice).toLocaleString()}`;
            document.getElementById('modalOriginalPrice').textContent = `₱${originalPrice.toLocaleString()}`;
            document.getElementById('modalSalePercentage').textContent = `${salePercentage}% OFF`;
            document.getElementById('modalSaleInfo').style.display = 'flex';
        } else {
            document.getElementById('modalItemPrice').textContent = `₱${originalPrice.toLocaleString()}`;
            document.getElementById('modalSaleInfo').style.display = 'none';
        }

        // Set details
        document.getElementById('modalCategory').textContent = item.shoe_category?.toUpperCase() || 'Not specified';
        document.getElementById('modalType').textContent = item.shoe_type || 'Not specified';
        document.getElementById('modalStock').textContent = `${item.shoe_stock} pieces`;

        // Handle wholesale tiers
        const wholesaleTiersContainer = document.getElementById('modalWholesaleTiers');
        if (item.wholesale_tiers && item.wholesale_tiers.length > 0) {
            wholesaleTiersContainer.innerHTML = item.wholesale_tiers.map(tier => `
            <div class="wholesale-tier-display">
                <div class="tier-info">
                    <span class="tier-range">${tier.min_quantity} - ${tier.max_quantity} items</span>
                    <span class="tier-discount">${Math.round(parseFloat(tier.wholesale_discount))}% discount</span>
                </div>
            </div>
        `).join('');
        } else {
            wholesaleTiersContainer.innerHTML = '<p>No wholesale tier set</p>';
        }

        // Handle images
        try {
            const images = JSON.parse(item.shoe_image) || [];
            currentModalImages = images;
            currentImageIndex = 0;

            if (images.length > 0) {
                updateModalImages();
            } else {
                document.getElementById('modalMainImage').src = 'images/placeholder.jpg';
                document.getElementById('modalImageThumbnails').innerHTML = '<p>No images available</p>';
            }
        } catch (e) {
            console.error('Error parsing images:', e);
            document.getElementById('modalMainImage').src = 'images/placeholder.jpg';
            document.getElementById('modalImageThumbnails').innerHTML = '<p>Error loading images</p>';
        }

        // Handle colors - convert color names back to hex for display
        const colorsContainer = document.getElementById('modalColors');
        try {
            let colorNames = [];
            if (typeof item.shoe_color === 'string' && item.shoe_color) {
                colorNames = JSON.parse(item.shoe_color);
            } else if (Array.isArray(item.shoe_color)) {
                colorNames = item.shoe_color;
            }

            if (colorNames && colorNames.length > 0) {
                colorsContainer.innerHTML = colorNames.map(colorName => {
                    let hexColor;
                    let displayName = colorName;

                    // Check if this is a custom color with embedded hex (format: "Name|#hex")
                    if (colorName.includes('|#')) {
                        const parts = colorName.split('|');
                        displayName = parts[0];
                        hexColor = parts[1];
                    }
                    // Handle standard colors from our mapping
                    else if (nameToHexMapping[colorName]) {
                        hexColor = nameToHexMapping[colorName];
                    }
                    // Fallback
                    else {
                        hexColor = '#CCCCCC';
                    }

                    return `<div class="color-display-item" style="background-color: ${hexColor}" title="${displayName}"></div>`;
                }).join('');
            } else {
                colorsContainer.innerHTML = '<p>No colors specified</p>';
            }
        } catch (e) {
            console.error('Error handling colors:', e);
            colorsContainer.innerHTML = '<p>Error loading colors</p>';
        }

        // Handle sizes
        try {
            const sizes = JSON.parse(item.shoe_size) || [];
            const sizesContainer = document.getElementById('modalSizes');

            if (sizes.length > 0) {
                sizesContainer.innerHTML = sizes.map(size =>
                    `<span class="size-display-item">${size}</span>`
                ).join('');
            } else {
                sizesContainer.innerHTML = '<p>No sizes specified</p>';
            }
        } catch (e) {
            console.error('Error parsing sizes:', e);
            document.getElementById('modalSizes').innerHTML = '<p>Error loading sizes</p>';
        }
    }

    function updateModalImages() {
        if (currentModalImages.length === 0) return;

        // Update main image
        document.getElementById('modalMainImage').src = currentModalImages[currentImageIndex];

        // Update thumbnails
        const thumbnailsContainer = document.getElementById('modalImageThumbnails');
        thumbnailsContainer.innerHTML = currentModalImages.map((image, index) =>
            `<div class="thumbnail ${index === currentImageIndex ? 'active' : ''}" onclick="selectImage(${index})">
            <img src="${image}" alt="Thumbnail ${index + 1}">
        </div>`
        ).join('');

        // Show/hide navigation buttons
        const prevBtn = document.querySelector('.prev-btn');
        const nextBtn = document.querySelector('.next-btn');

        if (currentModalImages.length <= 1) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
        } else {
            prevBtn.style.display = 'flex';
            nextBtn.style.display = 'flex';
            prevBtn.disabled = currentImageIndex === 0;
            nextBtn.disabled = currentImageIndex === currentModalImages.length - 1;
        }
    }

    function selectImage(index) {
        currentImageIndex = index;
        updateModalImages();
    }

    function previousImage() {
        if (currentImageIndex > 0) {
            currentImageIndex--;
            updateModalImages();
        }
    }

    function nextImage() {
        if (currentImageIndex < currentModalImages.length - 1) {
            currentImageIndex++;
            updateModalImages();
        }
    }

    function closeItemDetailsModal() {
        const modal = document.getElementById('itemDetailsModal');
        modal.classList.add('hidden');
        document.body.style.overflow = '';
        currentModalItemId = null;
        currentModalImages = [];
        currentImageIndex = 0;
    }

    function editItemFromModal() {
        if (currentModalItemId) {
            closeItemDetailsModal();
            editItem(currentModalItemId);
        }
    }


    function initializeImageUpload() {
        const imageInput = document.getElementById('imageInput');
        if (!imageInput) return;

        imageInput.addEventListener('change', function(e) {
            handleImageUpload(e, 'imagePreview', 'imageInput');
        });

        // Initialize edit form image upload
        const editImageInput = document.getElementById('editImageInput');
        if (editImageInput) {
            editImageInput.addEventListener('change', function(e) {
                handleImageUpload(e, 'editImagePreview', 'editImageInput', true);
            });
        }
    }

    function handleImageUpload(event, previewId, inputId, isEdit = false) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);

        if (!input || !preview) return;

        // Get current files
        let files = Array.from(event.target.files);

        // Get existing images count if in edit mode
        let existingCount = 0;
        if (isEdit) {
            existingCount = existingImagesToKeep.length;

            // Clear only new image previews, keep existing ones
            const newImagePreviews = preview.querySelectorAll('.new-image');
            newImagePreviews.forEach(el => el.remove());
        } else {
            // If not in edit mode, clear preview completely
            preview.innerHTML = '';
        }

        // Calculate total images (existing + new)
        const totalImages = existingCount + files.length;

        // Check if exceeding limit
        if (totalImages > 9) {
            showNotification(`You can upload a maximum of 9 images. You have ${existingCount} existing images.`, 'warning');
            // Trim file list to fit limit
            const allowedNew = 9 - existingCount;
            files = files.slice(0, allowedNew);
        }

        // If there are no new files after checking limits, return
        if (files.length === 0) {
            return;
        }

        // Process files
        files.forEach((file, index) => {
            // Validate file type
            if (!file.type.match('image.*')) {
                showNotification('Please select only image files', 'error');
                return;
            }

            // Validate file size (5MB max)
            if (file.size > 5 * 1024 * 1024) {
                showNotification('Image size should be less than 5MB', 'error');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = isEdit ? 'image-preview-item new-image' : 'image-preview-item';

                const actualIndex = isEdit ? existingCount + index + 1 : index + 1;

                div.innerHTML = `
                <img src="${e.target.result}" alt="Image ${actualIndex}">
                <div class="image-index">#${actualIndex}</div>
                ${isEdit ? '<span class="image-label">New</span>' : ''}
                <button type="button" onclick="${isEdit ? 'removeNewEditImage' : 'removeImage'}(${index})" title="Remove image">
                    <i class="fas fa-times"></i>
                </button>
            `;
                preview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });

        // Update slots and counter
        updateImageCounter(isEdit ? 'editImageCount' : null, isEdit ? 'editUploadSlots' : null, existingCount + files.length);
    }


    function updateImageCounter(counterId = null, slotsId = null, count = 0) {
        // Update count text
        const counterElem = document.querySelector(counterId ? `#${counterId}` : '.image-count');
        if (counterElem) {
            counterElem.textContent = `(${count}/9)`;
        }

        // Update slots
        const slotsContainer = document.querySelector(slotsId ? `#${slotsId}` : '.upload-slots');
        if (slotsContainer) {
            const slots = slotsContainer.querySelectorAll('.slot');
            slots.forEach((slot, i) => {
                if (i < count) {
                    slot.classList.add('filled');
                } else {
                    slot.classList.remove('filled');
                }
            });
        }

        // Update class on upload area
        const uploadArea = document.querySelector(counterId ?
            `#${counterId}`.replace('Count', '') : '#uploadArea');

        if (uploadArea) {
            if (count >= 9) {
                uploadArea.classList.add('limit-reached');
            } else {
                uploadArea.classList.remove('limit-reached');
            }
        }
    }

    /**
     * Remove image from preview and file input
     */
    function removeImage(index) {
        const input = document.getElementById('imageInput');
        if (!input) return;

        const dt = new DataTransfer();
        const files = Array.from(input.files);

        // Remove the file at the specified index
        files.splice(index, 1);

        // Re-add remaining files to input
        files.forEach(file => dt.items.add(file));
        input.files = dt.files;

        // Update preview
        const preview = document.getElementById('imagePreview');
        if (preview) {
            // Remove all previews
            preview.innerHTML = '';

            // Regenerate previews for remaining files
            files.forEach((file, i) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'image-preview-item';
                    div.innerHTML = `
                    <img src="${e.target.result}" alt="Image ${i+1}">
                    <div class="image-index">#${i+1}</div>
                    <button type="button" onclick="removeImage(${i})" title="Remove image">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                    preview.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        }

        // Update counter and slots
        updateImageCounter(null, null, files.length);
    }

    /**
     * Remove image from edit form preview and file input
     */
    function removeEditImage(index) {
        const input = document.getElementById('editImageInput');
        if (!input) return;

        const dt = new DataTransfer();
        const files = Array.from(input.files);

        // Remove the file
        files.splice(index, 1);

        // Re-add remaining files
        files.forEach(file => dt.items.add(file));
        input.files = dt.files;

        // Get existing images count
        const preview = document.getElementById('editImagePreview');
        if (!preview) return;

        const existingImagesCount = preview.querySelectorAll('.existing-image').length;

        // Remove all new image previews
        const newImages = preview.querySelectorAll('.new-image');
        newImages.forEach(img => img.remove());

        // Regenerate previews for remaining new files
        files.forEach((file, i) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'image-preview-item new-image';
                div.innerHTML = `
                <img src="${e.target.result}" alt="New Image ${i+1}">
                <div class="image-index">#${existingImagesCount + i + 1}</div>
                <span class="image-label">New</span>
                <button type="button" onclick="removeEditImage(${i})" title="Remove image">
                    <i class="fas fa-times"></i>
                </button>
            `;
                preview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });

        // Update counter and slots
        updateImageCounter('editImageCount', 'editUploadSlots', existingImagesCount + files.length);
    }

    /**
     * Form submission handling
     */
    function initializeFormSubmission() {
        const addItemForm = document.getElementById('addItemForm');
        if (!addItemForm) return;

        addItemForm.addEventListener('submit', function(e) {
            // Validate form
            if (!validateForm()) {
                e.preventDefault();
                return;
            }

            // Add selected colors and sizes to form
            addHiddenInputs();

            // Show loading state
            const submitButton = this.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
            }

            console.log('Form submitted with:', {
                colors: selectedColors,
                sizes: selectedSizes
            });
        });
    }


    function initializeEditFormSubmission() {
        const editItemForm = document.getElementById('editItemForm');
        if (!editItemForm) return;

        editItemForm.addEventListener('submit', function(e) {
            let keepExistingImagesInput = this.querySelector('input[name="keep_existing_images"]');
            if (!keepExistingImagesInput) {
                keepExistingImagesInput = document.createElement('input');
                keepExistingImagesInput.type = 'hidden';
                keepExistingImagesInput.name = 'keep_existing_images';
                this.appendChild(keepExistingImagesInput);
            }
            keepExistingImagesInput.value = JSON.stringify(existingImagesToKeep);

            // Validate form
            if (!validateEditForm()) {
                e.preventDefault();
                return;
            }

            // Add selected colors and sizes to form
            addEditHiddenInputs();

            // Show loading state
            const submitButton = this.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            }
            console.log('Updating item with existing images to keep:', existingImagesToKeep);
        });

        // PUT THE ENHANCED EDIT FORM IMAGE UPLOAD CODE HERE:
        const editImageInput = document.getElementById('editImageInput');
        if (editImageInput) {
            editImageInput.addEventListener('change', function(e) {
                const files = Array.from(e.target.files);
                const existingCount = existingImagesToKeep.length;
                const maxNew = 9 - existingCount;

                if (files.length > maxNew) {
                    showNotification(`You can only upload ${maxNew} more images (${existingCount} existing images)`, 'warning');
                    // Trim files to allowed amount
                    const dt = new DataTransfer();
                    files.slice(0, maxNew).forEach(file => dt.items.add(file));
                    this.files = dt.files;
                    return;
                }

                handleImageUpload(e, 'editImagePreview', 'editImageInput', true);
            });
        }
    }


    function validateEditForm() {
        const form = document.getElementById('editItemForm');
        if (!form) return false;

        const required = form.querySelectorAll('[required]');
        let isValid = true;

        required.forEach(field => {
            if (!field.value.trim()) {
                showFieldError(field, 'This field is required');
                isValid = false;
            } else {
                clearFieldError(field);
            }
        });

        // Validate at least one color is selected
        if (selectedColors.length === 0) {
            showNotification('Please select at least one color', 'error');
            isValid = false;
        }

        // Validate at least one size is selected
        if (selectedSizes.length === 0) {
            showNotification('Please select at least one size', 'error');
            isValid = false;
        }

        return isValid;
    }

    function addEditHiddenInputs() {
        const form = document.getElementById('editItemForm');
        if (!form) return;

        // Remove existing hidden inputs
        const existingInputs = form.querySelectorAll('input[name="colors[]"], input[name="sizes[]"]');
        existingInputs.forEach(input => input.remove());

        const updatedMapping = updateColorMappingWithCustom();

        // Add color inputs
        selectedColors.forEach(color => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'colors[]';
            input.value = color;
            form.appendChild(input);

            const colorName = updatedMapping[color];
            if (colorName) {
                const nameInput = document.createElement('input');
                nameInput.type = 'hidden';
                nameInput.name = 'color_names[]';
                nameInput.value = colorName;
                form.appendChild(nameInput);
            }
        });

        // Add size inputs
        selectedSizes.forEach(size => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'sizes[]';
            input.value = size;
            form.appendChild(input);
        });
    }

    /**
     * Modal event handlers
     */
    function initializeModalEvents() {
        // Close modal when clicking outside
        const modals = document.querySelectorAll('.modal-overlay');
        modals.forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeAllModals();
                }
            });
        });

        // Close modal with escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAllModals();
            }
        });
    }
</script>

</html>