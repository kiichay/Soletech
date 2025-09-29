function showTab(tabName) {
    // Hide all tab contents
    const tabContents = document.querySelectorAll(".tab-content")
    tabContents.forEach((content) => {
        content.classList.remove("active")
    })

    // Remove active class from all tab buttons
    const tabButtons = document.querySelectorAll(".tab-btn")
    tabButtons.forEach((button) => {
        button.classList.remove("active")
    })

    // Show selected tab content
    const selectedTab = document.getElementById(tabName + "-tab")
    if (selectedTab) {
        selectedTab.classList.add("active")
    }

    // Add active class to clicked button
    const clickedButton = event.target.closest(".tab-btn")
    if (clickedButton) {
        clickedButton.classList.add("active")
    }
}

// Search functionality
document.addEventListener("DOMContentLoaded", () => {
    const searchInput = document.getElementById("searchInput")
    if (searchInput) {
        searchInput.addEventListener("input", function () {
            const searchTerm = this.value.toLowerCase()
            const tableRows = document.querySelectorAll(".users-table tbody tr")

            tableRows.forEach((row) => {
                const userName = row.querySelector(".user-name")?.textContent.toLowerCase() || ""
                const userEmail = row.querySelector(".user-email")?.textContent.toLowerCase() || ""
                const planName = row.querySelector(".plan-badge")?.textContent.toLowerCase() || ""

                if (userName.includes(searchTerm) || userEmail.includes(searchTerm) || planName.includes(searchTerm)) {
                    row.style.display = ""
                } else {
                    row.style.display = "none"
                }
            })
        })
    }
})

// Modal functions
document.addEventListener("DOMContentLoaded", () => {
    const filterSelects = document.querySelectorAll(".filter-select")

    filterSelects.forEach((select) => {
        select.addEventListener("change", function () {
            // Filter logic would go here
            console.log("Filter changed:", this.value)
        })
    })
})

function openPlanModal() {
    document.getElementById("planModal").style.display = "block"
}

function closePlanModal() {
    document.getElementById("planModal").style.display = "none"
    // Reset form
    document.querySelector(".plan-form").reset()
    // Reset features to just one input
    const featuresContainer = document.querySelector(".features-container")
    featuresContainer.innerHTML = `
    <div class="feature-input">
      <input type="text" name="features[]" placeholder="Enter a feature" required>
      <button type="button" class="btn-remove" onclick="removeFeature(this)">
        <i class="fa fa-times"></i>
      </button>
    </div>
  `
}

function addFeature() {
    const featuresContainer = document.querySelector(".features-container")
    const newFeature = document.createElement("div")
    newFeature.className = "feature-input"
    newFeature.innerHTML = `
    <input type="text" name="features[]" placeholder="Enter a feature" required>
    <button type="button" class="btn-remove" onclick="removeFeature(this)">
      <i class="fa fa-times"></i>
    </button>
  `
    featuresContainer.appendChild(newFeature)
}

function removeFeature(button) {
    const featuresContainer = document.querySelector(".features-container")
    if (featuresContainer.children.length > 1) {
        button.parentElement.remove()
    }
}

window.onclick = (event) => {
    const modal = document.getElementById("planModal")
    if (event.target == modal) {
        closePlanModal()
    }
}

function editPlan(planId) {
    alert("Edit plan " + planId + " modal would open here")
}

function viewPlanDetails(planId) {
    alert("View plan " + planId + " details modal would open here")
}
