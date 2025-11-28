// Modal functions
function openModal(modalId) {
    document.getElementById(modalId).style.display = "block"
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = "none"

    // Reset forms
    if (modalId === "createModal") {
        document.getElementById("createForm").reset()
        document.getElementById("imagePreview").innerHTML = ""
    } else if (modalId === "editModal") {
        document.getElementById("editForm").reset()
        document.getElementById("editImagePreview").innerHTML = ""
    }
}

// Close modal when clicking outside
window.onclick = (event) => {
    if (event.target.classList.contains("modal")) {
        event.target.style.display = "none"
    }
}

// Preview images for create form
function previewImages(event) {
    const preview = document.getElementById("imagePreview")
    preview.innerHTML = ""

    const files = event.target.files

    for (let i = 0; i < files.length; i++) {
        const file = files[i]
        const reader = new FileReader()

        reader.onload = (e) => {
            const div = document.createElement("div")
            div.className = "preview-item"
            div.innerHTML = `<img src="${e.target.result}" alt="Preview">`
            preview.appendChild(div)
        }

        reader.readAsDataURL(file)
    }
}

// Preview images for edit form
function previewEditImages(event) {
    const preview = document.getElementById("editImagePreview")
    preview.innerHTML = ""

    const files = event.target.files

    for (let i = 0; i < files.length; i++) {
        const file = files[i]
        const reader = new FileReader()

        reader.onload = (e) => {
            const div = document.createElement("div")
            div.className = "preview-item"
            div.innerHTML = `<img src="${e.target.result}" alt="Preview">`
            preview.appendChild(div)
        }

        reader.readAsDataURL(file)
    }
}


// Create shoe
document.getElementById("createForm").addEventListener("submit", async function (e) {
    e.preventDefault();

    const formData = new FormData(this);

    try {
        const response = await fetch("admin_backend/create.php", {
            method: "POST",
            body: formData,
        });

        const result = await response.json();

        if (result.success) {
            alert("Shoe created successfully!");
            closeModal("createModal");
            location.reload();
        } else {
            alert("Error: " + result.message);
        }
    } catch (error) {
        alert("Error creating shoe: " + error.message);
    }
});

// View shoe details
async function viewShoe(id) {
    try {
        const response = await fetch(`admin_backend/read.php?id=${id}`);
        const result = await response.json();

        if (result.success) {
            const shoe = result.data;
            let imagesHtml = "";
            let thumbnailsHtml = "";

            if (shoe.images.length > 0) {
                imagesHtml = `
                    <div class="main-image">
                        <img id="mainImage" src="${shoe.images[0].image_path}" alt="${shoe.item_name}">
                    </div>
                `;

                if (shoe.images.length > 1) {
                    thumbnailsHtml = '<div class="thumbnail-images">';
                    shoe.images.forEach((img, index) => {
                        // use data-src instead of inline onclick
                        thumbnailsHtml += `
                        <div class="thumbnail ${index === 0 ? "active" : ""}" data-src="${img.image_path}">
                            <img src="${img.image_path}" alt="Thumbnail">
                        </div>
                        `;
                    });
                    thumbnailsHtml += "</div>";
                }
            } else {
                imagesHtml = '<div class="main-image"><div class="no-image">No Image Available</div></div>';
            }

            const content = `
                <div class="detail-container">
                    <div class="detail-images">
                        ${imagesHtml}
                        ${thumbnailsHtml}
                    </div>
                    <div class="detail-info">
                        <h2>${shoe.item_name}</h2>
                        
                        <div class="detail-row">
                            <div class="detail-label">Category</div>
                            <div class="detail-value">${shoe.category || "N/A"}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">Type</div>
                            <div class="detail-value">${shoe.type || "N/A"}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">Materials</div>
                            <div class="detail-value">${shoe.materials || "N/A"}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">Description</div>
                            <div class="detail-value">${shoe.description || "No description available"}</div>
                        </div>
                        
                        <div class="detail-actions">
                            <button class="btn btn-primary" onclick="editShoe(${shoe.id})">Edit</button>
                            <button class="btn btn-danger" onclick="deleteShoe(${shoe.id})">Delete</button>
                        </div>
                    </div>
                </div>
            `;

            document.getElementById("viewContent").innerHTML = content;
            document.querySelectorAll('.thumbnail').forEach(th => {
                th.addEventListener('click', function () {
                    const src = this.getAttribute('data-src');
                    const main = document.getElementById('mainImage');
                    if (main) main.src = src;
                    document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                });
            });
            openModal("viewModal");
        } else {
            alert("Error: " + result.message);
        }
    } catch (error) {
        alert("Error loading shoe details: " + error.message);
    }
}

// Edit shoe
async function editShoe(id) {
    closeModal("viewModal");

    try {
        const response = await fetch(`admin_backend/read.php?id=${id}`);
        const result = await response.json();

        if (result.success) {
            const shoe = result.data;

            document.getElementById("edit_id").value = shoe.id;
            document.getElementById("edit_item_name").value = shoe.item_name;
            document.getElementById("edit_description").value = shoe.description;
            document.getElementById("edit_materials").value = shoe.materials;
            document.getElementById("edit_category").value = shoe.category;
            document.getElementById("edit_type").value = shoe.type;

            // Display current images
            const currentImagesDiv = document.getElementById("currentImages");
            currentImagesDiv.innerHTML = "";

            shoe.images.forEach((img) => {
                const div = document.createElement("div");
                div.className = "current-image-item";
                div.innerHTML = `
                    <img src="${img.image_path}" alt="Current image">
                    <button type="button" class="delete-image-btn" onclick="deleteImage(${img.id}, this.parentElement)">×</button>
                `;
                currentImagesDiv.appendChild(div);
            });

            openModal("editModal");
        }
    } catch (error) {
        alert("Error loading shoe data: " + error.message);
    }
}

// Update shoe
document.getElementById("editForm").addEventListener("submit", async function (e) {
    e.preventDefault();

    const formData = new FormData(this);

    try {
        const response = await fetch("admin_backend/update.php", {
            method: "POST",
            body: formData,
        });

        const result = await response.json();

        if (result.success) {
            alert("Shoe updated successfully!");
            closeModal("editModal");
            location.reload();
        } else {
            alert("Error: " + result.message);
        }
    } catch (error) {
        alert("Error updating shoe: " + error.message);
    }
});

// Delete shoe
async function deleteShoe(id) {
    if (!confirm("Are you sure you want to delete this shoe? This action cannot be undone.")) return;

    try {
        const formData = new FormData();
        formData.append("id", id);

        const response = await fetch("admin_backend/delete.php", {
            method: "POST",
            body: formData,
        });

        const result = await response.json();

        if (result.success) {
            alert("Shoe deleted successfully!");
            closeModal("viewModal");
            location.reload();
        } else {
            alert("Error: " + result.message);
        }
    } catch (error) {
        alert("Error deleting shoe: " + error.message);
    }
}

// Delete individual image
async function deleteImage(imageId, element) {
    if (!confirm("Are you sure you want to delete this image?")) return;

    try {
        const formData = new FormData();
        formData.append("image_id", imageId);

        const response = await fetch("admin_backend/delete-image.php", {
            method: "POST",
            body: formData,
        });

        const result = await response.json();

        if (result.success) {
            element.remove();
            alert("Image deleted successfully!");
        } else {
            alert("Error: " + result.message);
        }
    } catch (error) {
        alert("Error deleting image: " + error.message);
    }
}

// SEARCH FUNCTION FOR SHOE GRID
document.getElementById("searchInput").addEventListener("keyup", function () {
    const query = this.value.toLowerCase().trim();
    const cards = document.querySelectorAll(".shoe-card");

    cards.forEach(card => {
        const name = card.querySelector("h3")?.textContent.toLowerCase() || "";
        const category = card.querySelector(".category")?.textContent.toLowerCase() || "";
        const description = card.querySelector(".description")?.textContent.toLowerCase() || "";

        // Check if query matches any of the text
        if (
            name.includes(query) ||
            category.includes(query) ||
            description.includes(query)
        ) {
            card.style.display = "block"; // show card
        } else {
            card.style.display = "none"; // hide card
        }
    });
});

