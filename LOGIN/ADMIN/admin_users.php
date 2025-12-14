<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

logActivity(
    $_SESSION['user_id'],
    'admin',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed admin users management page',
    'Users Management',
    'success'
);
?>

<!DOCTYPE html>
<html>

<head>
    <link rel="stylesheet" href="css/admin.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './admin_account.php'; ?>

    <div class="bar-home">
        <h1>Users</h1>
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Search users..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" onkeyup="filterUsers()">
            <i class="fa fa-search"></i>
        </div>
        <div class="admin-profile">
            <i class="fa fa-user-circle-o"></i>
            <span><?php echo htmlspecialchars($admin_username); ?></span>
        </div>
    </div>

    <div class=" main-content">
        <div class="content-header">
            <div class="filter-tabs">
                <a href="?type=seller<?php echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?>"
                    class="filter-tab <?php echo ($_GET['type'] ?? 'seller') === 'seller' ? 'active' : ''; ?>">
                    <i class="fa fa-store"></i>
                    <span>Sellers</span>
                    <div class="tab-indicator"></div>
                </a>
                <a href="?type=buyer<?php echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?>"
                    class="filter-tab <?php echo ($_GET['type'] ?? 'seller') === 'buyer' ? 'active' : ''; ?>">
                    <i class="fa fa-user"></i>
                    <span>Buyers</span>
                    <div class="tab-indicator"></div>
                </a>
            </div>

            <button id="openModalBtn" class="btn-primary">
                <i class="fa fa-user-plus"></i> Create Admin
            </button>

            <!-- Modal -->
            <div id="create-form" class="create-form">
                <div class="create-content">
                    <h2 style="margin-bottom: 15px; color: #5d4e37;">Create New Admin</h2>
                    <form action="create_admin.php" method="POST" class="plan-form" id="adminForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="adminUsername">Admin Username *</label>
                                <input type="text" id="adminUsername" name="name" required>
                            </div>

                            <div class="form-group" style="position: relative;">
                                <label for="adminPassword">Admin Password *</label>
                                <input type="password" id="adminPassword" name="password" required style="padding-right: 40px;">
                                <button type="button" id="togglePassword"
                                    style="position: absolute; right: 10px; top: 32px; background: none; border: none; cursor: pointer;">
                                    <i class="fa fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" class="btn-secondary" onclick="closeModal()">Cancel</button>
                            <button type="submit" class="btn-primary"><i class="fa fa-save"></i> Create Admin</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        <?php
        $type = $_GET['type'] ?? 'seller';
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $limit = 5; // Users per page
        $offset = ($page - 1) * $limit;

        $servername = "localhost";
        $username = "root";
        $password = "1234";
        $dbname = "capstone";

        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        if ($type === 'seller') {
            $countSql = "SELECT COUNT(*) as total FROM seller e
            LEFT JOIN seller_verification s ON s.seller_id = e.seller_id
            WHERE s.is_verified = 1";
            $sql = "SELECT 
                e.seller_id AS seller_id,
                e.seller_username,
                e.seller_firstname,
                e.seller_lastname,
                e.seller_middleinitial,
                e.seller_password,
                e.seller_contactnumber,
                e.seller_email,
                e.seller_address,
                e.seller_profileimage,
                s.verification_id,
                s.is_verified AS verification_status,
                s.verified_by,
                s.verified_at,
                a.admin_username AS verified_by_admin
            FROM seller e
            LEFT JOIN seller_verification s ON s.seller_id = e.seller_id
            LEFT JOIN admin a ON a.admin_id = s.verified_by
            WHERE s.is_verified = 1
            ORDER BY verification_status DESC,e.seller_username
            LIMIT $limit OFFSET $offset";
        } else {
            $countSql = "SELECT COUNT(*) as total FROM buyer";
            $sql = "SELECT 
                b.buyer_id   AS buyer_id,
                b.buyer_username,
                b.buyer_firstname,
                b.buyer_lastname,
                b.buyer_middleinitial,
                b.buyer_password,
                b.buyer_contactnumber,
                b.buyer_address,
                b.buyer_profileimage,
                b.buyer_email
            FROM buyer b
            ORDER BY b.buyer_username
            LIMIT $limit OFFSET $offset";
        }

        $countResult = $conn->query($countSql);
        $totalUsers = $countResult->fetch_assoc()['total'];
        $totalPages = ceil($totalUsers / $limit);

        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            echo "<div class='table-container' id='tableContainer'>";
            echo "<table class='users-table'>";
            echo "<thead>";
            echo "<tr>";
            echo "<th>Profile</th>";
            echo "<th>Name</th>";
            echo "<th>Username</th>";
            echo "<th>Contact</th>";
            echo "<th>Address</th>";
            if ($type === 'seller') {
                echo "<th>Status</th>";
            }
            echo "<th>Actions</th>";
            echo "</tr>";
            echo "</thead>";
            echo "<tbody id='usersTableBody'>";

            while ($row = $result->fetch_assoc()) {
                if ($type === 'seller') {
                    $id        = $row['seller_id'];
                    $username  = $row['seller_username'];
                    $firstname = $row['seller_firstname'];
                    $lastname  = $row['seller_lastname'];
                    $middle    = $row['seller_middleinitial'];
                    $password  = $row['seller_password'];
                    $contact   = $row['seller_contactnumber'];
                    $email     = $row['seller_email'];
                    $address   = $row['seller_address'];
                    $image     = '../' . $row['seller_profileimage'];
                    $verified  = $row['verification_status'] == 1 ? 1 : 0;
                    $verifiedBy = $row['verified_by_admin'] ?? '';
                    $verifiedAt = $row['verified_at'] ?? '';
                } else {
                    $id        = $row['buyer_id'];
                    $username  = $row['buyer_username'];
                    $firstname = $row['buyer_firstname'];
                    $lastname  = $row['buyer_lastname'];
                    $middle    = $row['buyer_middleinitial'];
                    $password  = $row['buyer_password'];
                    $contact   = $row['buyer_contactnumber'];
                    $address   = $row['buyer_address'];
                    $email     = $row['buyer_email'];
                    $image     = '../' . $row['buyer_profileimage'];
                    $verified  = 0;
                    $verifiedBy = '';
                    $verifiedAt = '';
                }

                $fullName   = htmlspecialchars($firstname . ' ' . $lastname);
                $searchData = strtolower($fullName . ' ' . $username . ' ' . $contact);

                echo "<tr class='user-row' 
                        data-id='" . htmlspecialchars($id) . "'
                        data-username='" . htmlspecialchars($username) . "'
                        data-firstname='" . htmlspecialchars($firstname) . "'
                        data-lastname='" . htmlspecialchars($lastname) . "'
                        data-middle='" . htmlspecialchars($middle) . "'
                        data-password='" . htmlspecialchars($password) . "'
                        data-contact='" . htmlspecialchars($contact) . "'
                        data-address='" . htmlspecialchars($address) . "'
                        data-email='" . htmlspecialchars($email) . "'
                        data-image='" . htmlspecialchars($image) . "'
                        data-verified='" . htmlspecialchars($verified) . "'
                        data-verifiedby='" . htmlspecialchars($verifiedBy) . "'
                        data-verifiedat='" . htmlspecialchars($verifiedAt) . "'
                        data-search='{$searchData}'>";

                // Profile column
                echo "<td class='profile-cell'>";
                echo "<div class='profile-avatar'>";
                echo "<img src='" . htmlspecialchars($image) . "' alt='Profile' onerror=\"this.src='images/default-avatar.jpg'\">";
                if ($type === 'seller' && $verified === 1) {
                    echo "<div class='verified-badge'><i class='fa fa-check-circle'></i></div>";
                }
                echo "</div>";
                echo "</td>";

                // Name column
                echo "<td class='name-cell'>";
                echo "<div class='user-name'>{$fullName}</div>";
                echo "</td>";

                // Username column
                echo "<td class='username-cell'>";
                echo "<span class='username'>@" . htmlspecialchars($username) . "</span>";
                echo "</td>";

                // Contact column
                echo "<td class='contact-cell'>";
                echo "<div class='contact-info'>";
                echo "<i class='fa fa-phone'></i> " . htmlspecialchars($contact);
                echo "</div>";
                echo "</td>";

                // Address column
                echo "<td class='address-cell'>";
                echo "<div class='address-text'>" . htmlspecialchars($address) . "</div>";
                echo "</td>";

                // Status column (only for sellers)
                if ($type === 'seller') {
                    echo "<td class='status-cell'>";
                    if ($verified === 1) {
                        echo "<span class='status-badge verified'><i class='fa fa-check-circle'></i> Verified</span>";
                    } else {
                        echo "<span class='status-badge pending'><i class='fa fa-clock-o'></i> Pending</span>";
                    }
                    echo "</td>";
                }

                // Actions column
                echo "<td class='actions-cell'>";
                echo "<button class='view-btn' onclick='showUserDetails(this.closest(\".user-row\"))'>";
                echo "<i class='fa fa-eye'></i> View";
                echo "</button>";
                echo "</td>";

                echo "</tr>";
            }

            echo "</tbody>";
            echo "</table>";
            echo "</div>"; // table-container

            if ($totalPages > 1) {
                echo "<div class='pagination-container'>";
                echo "<div class='pagination-info'>";
                echo "Showing " . (($page - 1) * $limit + 1) . " to " . min($page * $limit, $totalUsers) . " of {$totalUsers} users";
                echo "</div>";
                echo "<div class='pagination-controls'>";

                // Previous button
                if ($page > 1) {
                    $prevPage = $page - 1;
                    $prevUrl = "?type={$type}&page={$prevPage}";
                    if (isset($_GET['search'])) {
                        $prevUrl .= "&search=" . urlencode($_GET['search']);
                    }
                    echo "<a href='{$prevUrl}' class='pagination-btn'>";
                    echo "<i class='fa fa-chevron-left'></i> Previous";
                    echo "</a>";
                }

                // Page numbers
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);

                if ($startPage > 1) {
                    $firstUrl = "?type={$type}&page=1";
                    if (isset($_GET['search'])) {
                        $firstUrl .= "&search=" . urlencode($_GET['search']);
                    }
                    echo "<a href='{$firstUrl}' class='pagination-number'>1</a>";
                    if ($startPage > 2) {
                        echo "<span class='pagination-dots'>...</span>";
                    }
                }

                for ($i = $startPage; $i <= $endPage; $i++) {
                    $pageUrl = "?type={$type}&page={$i}";
                    if (isset($_GET['search'])) {
                        $pageUrl .= "&search=" . urlencode($_GET['search']);
                    }
                    $activeClass = ($i == $page) ? ' active' : '';
                    echo "<a href='{$pageUrl}' class='pagination-number{$activeClass}'>{$i}</a>";
                }

                if ($endPage < $totalPages) {
                    if ($endPage < $totalPages - 1) {
                        echo "<span class='pagination-dots'>...</span>";
                    }
                    $lastUrl = "?type={$type}&page={$totalPages}";
                    if (isset($_GET['search'])) {
                        $lastUrl .= "&search=" . urlencode($_GET['search']);
                    }
                    echo "<a href='{$lastUrl}' class='pagination-number'>{$totalPages}</a>";
                }

                // Next button
                if ($page < $totalPages) {
                    $nextPage = $page + 1;
                    $nextUrl = "?type={$type}&page={$nextPage}";
                    if (isset($_GET['search'])) {
                        $nextUrl .= "&search=" . urlencode($_GET['search']);
                    }
                    echo "<a href='{$nextUrl}' class='pagination-btn'>";
                    echo "Next <i class='fa fa-chevron-right'></i>";
                    echo "</a>";
                }

                echo "</div>";
                echo "</div>";
            }
        } else {
            echo "<div class='empty-state'>";
            echo "<i class='fa fa-users'></i>";
            echo "<h3>No " . htmlspecialchars($type) . "s found</h3>";
            echo "<p>There are currently no " . htmlspecialchars($type) . "s in the system.</p>";
            echo "</div>";
        }

        $conn->close();
        ?>

        <!-- User Detail Modal -->
        <div id="userDetailModal" class="modal-overlay">
            <div class="modal-container">
                <div class="modal-header">
                    <h2><i class="fa fa-user"></i> User Details</h2>
                    <button class="close-btn" onclick="closeUserPanel()">
                        <i class="fa fa-times"></i>
                    </button>
                </div>

                <div class="modal-content">
                    <div class="user-profile-section">
                        <div class="profile-image-container">
                            <img id="detail-image" src="./uploads/download.png" alt="Profile Image">
                            <div id="verified-badge" class="verified-badge-large">
                                <i class="fa fa-check-circle"></i>
                            </div>
                        </div>
                        <div class="profile-info">
                            <h3 id="detail-fullname"></h3>
                            <p class="username">@<span id="detail-username"></span></p>
                            <p class="user-id">ID: <span id="detail-id"></span></p>
                        </div>
                    </div>

                    <div class="details-grid">
                        <div class="detail-section">
                            <h4><i class="fa fa-phone"></i> Contact Information</h4>
                            <div class="detail-item">
                                <label>Phone Number:</label>
                                <span id="detail-contactnum"></span>
                            </div>
                            <div class="detail-item">
                                <label>Address:</label>
                                <span id="detail-address"></span>
                            </div>
                            <div class="detail-item">
                                <label>Email Address:</label>
                                <span id="detail-email"></span>
                            </div>
                        </div>

                        <div class="detail-section">
                            <h4><i class="fa fa-user"></i> Personal Details</h4>
                            <div class="detail-item">
                                <label>First Name:</label>
                                <span id="detail-firstname"></span>
                            </div>
                            <div class="detail-item">
                                <label>Last Name:</label>
                                <span id="detail-lastname"></span>
                            </div>
                            <div class="detail-item">
                                <label>Middle Initial:</label>
                                <span id="detail-middleinit"></span>
                            </div>
                        </div>

                        <div class="detail-section verification-section" id="verificationInfo">
                            <h4><i class="fa fa-check-circle"></i> Verification Status</h4>
                            <div class="detail-item">
                                <label>Verified By:</label>
                                <span id="detail-verifiedBy"></span>
                            </div>
                            <div class="detail-item">
                                <label>Verified Date:</label>
                                <span id="detail-verifiedDate"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById("adminForm").addEventListener("submit", async function(e) {
            e.preventDefault();

            const form = e.target;
            const formData = new FormData(form);

            try {
                const response = await fetch("create_admin.php", {
                    method: "POST",
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert("✅ Admin account created successfully!");
                    form.reset();
                    closeModal();
                } else {
                    alert("❌ " + result.message);
                }

            } catch (error) {
                console.error("Error:", error);
                alert("⚠️ Server error — please try again later.");
            }
        });

        const modals = document.getElementById("create-form");
        const openBtns = document.getElementById("openModalBtn");

        openBtns.onclick = function() {
            modals.style.display = "flex"; // show modal
        };

        function closeModal() {
            modals.style.display = "none";
        }

        // Close when clicking outside the modal content
        window.onclick = function(event) {
            if (event.target === modal) {
                closeModal();
            }
        };

        // 👁️ Toggle password visibility
        document.getElementById("togglePassword").addEventListener("click", function() {
            const passwordField = document.getElementById("adminPassword");
            const eyeIcon = document.getElementById("eyeIcon");

            if (passwordField.type === "password") {
                passwordField.type = "text";
                eyeIcon.classList.replace("fa-eye", "fa-eye-slash");
            } else {
                passwordField.type = "password";
                eyeIcon.classList.replace("fa-eye-slash", "fa-eye");
            }
        });


        function updateURL() {
            const searchTerm = document.getElementById('searchInput').value;
            const urlParams = new URLSearchParams(window.location.search);

            if (searchTerm.trim() !== '') {
                urlParams.set('search', searchTerm);
            } else {
                urlParams.delete('search');
            }

            // Reset to page 1 when searching
            urlParams.set('page', '1');

            const newURL = window.location.pathname + '?' + urlParams.toString();
            window.history.replaceState({}, '', newURL);
        }

        function filterUsers() {
            const searchInput = document.getElementById('searchInput');
            const searchTerm = searchInput.value.toLowerCase();
            const userRows = document.querySelectorAll('.user-row');
            let visibleCount = 0;

            updateURL();

            userRows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                if (searchData.includes(searchTerm)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Show/hide no results message
            const tableContainer = document.getElementById('tableContainer');
            let noResultsMsg = document.querySelector('.search-no-results');

            if (visibleCount === 0 && searchTerm !== '') {
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('div');
                    noResultsMsg.className = 'search-no-results';
                    noResultsMsg.innerHTML = `
    <i class="fa fa-search"></i>
    <h3>No users found</h3>
    <p>No users match your search for "${searchTerm}"</p>
    `;
                    tableContainer.parentNode.appendChild(noResultsMsg);
                }
                noResultsMsg.style.display = 'block';
                tableContainer.style.display = 'none';
            } else {
                if (noResultsMsg) {
                    noResultsMsg.style.display = 'none';
                }
                tableContainer.style.display = 'block';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            if (searchInput.value.trim() !== '') {
                filterUsers();
            }
        });

        function showUserDetails(row) {
            const data = {
                id: row.dataset.id,
                username: row.dataset.username,
                firstname: row.dataset.firstname,
                lastname: row.dataset.lastname,
                middle: row.dataset.middle,
                password: row.dataset.password,
                contact: row.dataset.contact,
                address: row.dataset.address,
                email: row.dataset.email,
                image: row.dataset.image,
                verified: parseInt(row.dataset.verified, 10),
                verifiedby: row.dataset.verifiedby,
                verifiedat: row.dataset.verifiedat
            };
            showUserPanel(data);
        }

        function showUserPanel(data) {
            // Fill in the details
            document.getElementById('detail-username').innerText = data.username;
            document.getElementById('detail-firstname').innerText = data.firstname;
            document.getElementById('detail-lastname').innerText = data.lastname;
            document.getElementById('detail-middleinit').innerText = data.middle || 'N/A';
            document.getElementById('detail-contactnum').innerText = data.contact;
            document.getElementById('detail-email').innerText = data.email;
            document.getElementById('detail-address').innerText = data.address;
            document.getElementById('detail-image').src = data.image;
            document.getElementById('detail-id').innerText = data.id;
            document.getElementById('detail-fullname').innerText = data.firstname + ' ' + data.lastname;

            // Handle verification info
            const verificationInfo = document.getElementById('verificationInfo');
            const verifiedBadge = document.getElementById('verified-badge');

            if (data.verified === 1) {
                document.getElementById('detail-verifiedBy').innerText = data.verifiedby || 'N/A';
                document.getElementById('detail-verifiedDate').innerText = data.verifiedat || 'N/A';
                verificationInfo.style.display = 'block';
                verifiedBadge.style.display = 'flex';
            } else {
                verificationInfo.style.display = 'none';
                verifiedBadge.style.display = 'none';
            }

            // Show the modal
            document.getElementById('userDetailModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeUserPanel() {
            document.getElementById('userDetailModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        document.getElementById('userDetailModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeUserPanel();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeUserPanel();
            }
        });
    </script>

</body>

</html>