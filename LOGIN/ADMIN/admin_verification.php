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
    'Accessed admin verification page',
    'Verification Management',
    'success'
);

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5; // 5 users per page
$offset = ($page - 1) * $limit;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Verification</title>
    <link rel="stylesheet" href="css/admin_verification.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <?php include './sidebar.php'; ?>

    <div class="admin-container">
        <!-- Header Bar -->
        <header class="header-bar">
            <h1>Verification</h1>
            <div class="header-actions">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search sellers..." class="search-input">
                    <i class="fa fa-search"></i>
                </div>
                <div class="user-profile">
                    <i class="fa fa-user-circle-o"></i>
                    <span><?php echo htmlspecialchars(ucfirst(strtolower($adminRow['admin_username'] ?? 'Admin'))); ?></span>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-header">
                <h2>Pending Verifications</h2>
                <div class="stats">
                    <?php
                    $servername = "localhost";
                    $username = "root";
                    $password = "1234";
                    $dbname = "capstone";

                    $conn = new mysqli($servername, $username, $password, $dbname);
                    if ($conn->connect_error) {
                        die("Connection failed: " . $conn->connect_error);
                    }

                    $countSql = "SELECT COUNT(*) as pending_count FROM seller s
                                LEFT JOIN seller_verification sv ON s.seller_id = sv.seller_id
                                WHERE sv.IS_VERIFIED = 0 OR sv.VERIFIED_BY IS NULL";
                    $countResult = $conn->query($countSql);
                    $totalRecords = $countResult->fetch_assoc()['pending_count'];
                    $totalPages = ceil($totalRecords / $limit);
                    ?>
                    <span class="stat-badge"><?php echo $totalRecords; ?> Pending</span>
                </div>
            </div>

            <!-- Replaced sellers-grid with sellers-table -->
            <div class="sellers-table-container">
                <table class="sellers-table">
                    <thead>
                        <tr>
                            <th>Profile</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th>Verification File</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT 
                                    s.seller_id,
                                    s.seller_username,
                                    s.seller_firstname,
                                    s.seller_lastname,
                                    s.seller_middleinitial,
                                    s.seller_password,
                                    s.seller_contactnumber,
                                    s.seller_address,
                                    s.seller_profileimage,
                                    s.seller_legitimacy,
                                    s.seller_email,
                                    sv.is_verified,
                                    sv.verified_by,
                                    sv.verified_at,
                                    dr.decline_message,
                                    dr.decline_created
                                FROM seller s
                                LEFT JOIN seller_verification sv 
                                    ON s.seller_id = sv.seller_id
                                LEFT JOIN decline_reasons dr 
                                    ON dr.decline_id = sv.decline_id
                                WHERE sv.IS_VERIFIED = 0
                                ORDER BY s.seller_firstname ASC
                                LIMIT $limit OFFSET $offset";

                        $result = $conn->query($sql);

                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                $displayFile = 'NO FILE';
                                if (!empty($row['seller_legitimacy']) && $row['seller_legitimacy'] !== 'null') {
                                    $filename = basename($row['seller_legitimacy']);
                                    if (strlen($filename) > 20) {
                                        $ext = pathinfo($filename, PATHINFO_EXTENSION);
                                        $name = pathinfo($filename, PATHINFO_FILENAME);
                                        $displayFile = substr($name, 0, 15) . '...' . ($ext ? '.' . $ext : '');
                                    } else {
                                        $displayFile = $filename;
                                    }
                                }

                                echo "<tr class='seller-row' 
                                    data-id='" . htmlspecialchars($row['seller_id']) . "'
                                    data-username='" . htmlspecialchars($row['seller_username']) . "'
                                    data-firstname='" . htmlspecialchars($row['seller_firstname']) . "'
                                    data-lastname='" . htmlspecialchars($row['seller_lastname']) . "'
                                    data-middle='" . htmlspecialchars($row['seller_middleinitial']) . "'
                                    data-password='" . htmlspecialchars($row['seller_password']) . "'
                                    data-contact='" . htmlspecialchars($row['seller_contactnumber']) . "'
                                    data-address='" . htmlspecialchars($row['seller_address']) . "'
                                    data-email='" . htmlspecialchars($row['seller_email']) . "'
                                    data-image='../" . htmlspecialchars($row['seller_profileimage']) . "'
                                    data-legitimacy='" . htmlspecialchars($row['seller_legitimacy'] ?? '') . "'>";

                                echo "<td class='profile-cell'>";
                                echo "<img src='../" . htmlspecialchars($row["seller_profileimage"]) . "' alt='Profile' class='profile-img'>";
                                echo "</td>";

                                echo "<td class='name-cell'>" . htmlspecialchars($row["seller_firstname"] . " " . $row["seller_lastname"]) . "</td>";
                                echo "<td class='username-cell'>@" . htmlspecialchars($row["seller_username"]) . "</td>";
                                echo "<td class='contact-cell'>" . htmlspecialchars($row["seller_contactnumber"]) . "</td>";
                                echo "<td class='address-cell'>" . htmlspecialchars($row["seller_address"]) . "</td>";

                                echo "<td class='file-cell'>";
                                if ($displayFile === 'NO FILE') {
                                    echo "<span class='no-file'>NO FILE</span>";
                                } else {
                                    echo "<span class='file-name' title='" . htmlspecialchars($row['seller_legitimacy'] ?? 'NO FILE') . "'>";
                                    echo "<i class='fas fa-file-alt'></i> " . htmlspecialchars($displayFile);
                                    echo "</span>";
                                }
                                echo "</td>";

                                echo "<td class='actions-cell'>";
                                echo "<button class='btn-approve' onclick='handleAction(\"approve\", " . $row['seller_id'] . ")'>";
                                echo "<i class='fas fa-check'></i>";
                                echo "</button>";
                                echo "<button class='btn-decline' onclick='handleAction(\"decline\", " . $row['seller_id'] . ")'>";
                                echo "<i class='fas fa-times'></i>";
                                echo "</button>";
                                echo "</td>";

                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='no-data-cell'>";
                            echo "<div class='no-data'>";
                            echo "<i class='fas fa-check-circle'></i>";
                            echo "<h3>All caught up!</h3>";
                            echo "<p>No pending verifications at the moment.</p>";
                            echo "</div>";
                            echo "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Added pagination controls -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>"
                                class="pagination-btn <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>" class="pagination-btn">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="pagination-info">
                        Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $totalRecords); ?> of <?php echo $totalRecords; ?> results
                    </div>
                </div>
            <?php endif; ?>

            <?php $conn->close(); ?>
        </main>

        <!-- User Detail Modal -->
        <div id="userDetailModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2>Seller Details</h2>
                    <button class="close-btn" onclick="closeUserPanel()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="user-details">
                        <div class="detail-section">
                            <div class="detail-row">
                                <label>ID:</label>
                                <span id="detail-id"></span>
                            </div>
                            <div class="detail-row">
                                <label>Username:</label>
                                <span id="detail-username"></span>
                            </div>
                            <div class="detail-row">
                                <label>Full Name:</label>
                                <span id="detail-fullname"></span>
                            </div>
                            <div class="detail-row">
                                <label>Contact:</label>
                                <span id="detail-contactnum"></span>
                            </div>
                            <div class="detail-row">
                                <label>Email Address:</label>
                                <span id="detail-email"></span>
                            </div>
                            <div class="detail-row">
                                <label>Address:</label>
                                <span id="detail-address"></span>
                            </div>
                            <div class="detail-row">
                                <label>Verification File:</label>
                                <span id="detail-legitimacy"></span>
                            </div>
                        </div>
                        <div class="profile-section">
                            <div class="profile-image-container">
                                <img id="detail-image" src="./uploads/download.png" alt="Profile Image" class="profile-image">
                            </div>
                        </div>
                        <div class="verification-file-section" id="verification-file-section" style="display:none; margin-top:20px; border-top:1px solid #ddd; padding-top:20px;">
                            <h3 style="margin-bottom:10px;">Verification File Preview</h3>
                            <div id="file-preview" style="border:1px solid #ddd; border-radius:8px; padding:10px; background:#f9f9f9; max-height:400px; overflow-y:auto;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Confirmation Modal -->
        <div id="confirmModal" class="modal">
            <div class="modal-content small">
                <div class="modal-body text-center">
                    <div class="confirmation-icon">
                        <i id="confirm-icon" class="fas fa-question-circle"></i>
                    </div>
                    <h3 id="modal-message">Confirm Action</h3>

                    <!-- Decline reason (hidden by default) -->
                    <div id="decline-reason-container" style="display:none; margin-top:10px;">
                        <textarea id="decline-reason"
                            placeholder="Enter reason for declining..."
                            class="decline-textarea"
                            style="width:100%; min-height:80px; padding:8px; border-radius:8px; border:1px solid #ccc;"></textarea>
                    </div>

                    <div class="modal-actions">
                        <button id="confirm-btn" class="btn btn-primary">Yes</button>
                        <button id="cancel-btn" class="btn btn-secondary">Cancel</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            let currentAction = null;
            let currentSellerId = null;

            document.getElementById('searchInput').addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const sellerRows = document.querySelectorAll('.seller-row');

                sellerRows.forEach(row => {
                    const name = row.querySelector('.name-cell').textContent.toLowerCase();
                    const username = row.querySelector('.username-cell').textContent.toLowerCase();

                    if (name.includes(searchTerm) || username.includes(searchTerm)) {
                        row.style.display = 'table-row';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });

            document.addEventListener("DOMContentLoaded", () => {
                document.querySelectorAll(".seller-row").forEach(row => {
                    row.addEventListener("click", (e) => {
                        // Don't trigger if clicking on action buttons
                        if (e.target.closest('.actions-cell')) return;

                        const data = {
                            id: row.dataset.id,
                            username: row.dataset.username,
                            firstname: row.dataset.firstname,
                            lastname: row.dataset.lastname,
                            middle: row.dataset.middle,
                            password: row.dataset.password,
                            contact: row.dataset.contact,
                            address: row.dataset.address,
                            image: row.dataset.image,
                            email: row.dataset.email,
                            legitimacy: row.dataset.legitimacy
                        };
                        showUserPanel(data);
                    });
                });
            });

            function showUserPanel(data) {
                document.getElementById('detail-id').textContent = data.id;
                document.getElementById('detail-username').textContent = data.username;
                document.getElementById('detail-fullname').textContent = `${data.firstname} ${data.middle || ''} ${data.lastname}`.trim();
                document.getElementById('detail-contactnum').textContent = data.contact;
                document.getElementById('detail-address').textContent = data.address;
                document.getElementById('detail-email').textContent = data.email;
                document.getElementById('detail-image').src = data.image;

                const legitimacyElement = document.getElementById('detail-legitimacy');
                const filePreviewSection = document.getElementById('verification-file-section');
                const filePreviewDiv = document.getElementById('file-preview');

                if (!data.legitimacy || data.legitimacy === "null") {
                    legitimacyElement.innerHTML = '<span class="no-file">NO FILE</span>';
                    filePreviewSection.style.display = 'none';
                } else {
                    const filename = data.legitimacy.split('/').pop();
                    const displayName = filename.length > 30 ? filename.substring(0, 27) + '...' : filename;
                    legitimacyElement.innerHTML = `
                    <a href="../${data.legitimacy}" download target="_blank" class="file-link">
                        <i class="fas fa-download"></i> ${displayName}
                    </a>`;
                    
                    loadFilePreview(data.legitimacy, filePreviewDiv);
                    filePreviewSection.style.display = 'block';
                }

                document.getElementById('userDetailModal').style.display = 'flex';
            }

            function loadFilePreview(filePath, previewDiv) {
                previewDiv.innerHTML = '<p style="color:#999; text-align:center; padding:20px;"><i class="fas fa-spinner fa-spin"></i> Loading preview...</p>';
                
                const filename = filePath.split('/').pop().toLowerCase();
                const ext = filename.split('.').pop().toLowerCase();
                
                // Image files
                if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
                    const img = document.createElement('img');
                    img.src = '../' + filePath;
                    img.style.maxWidth = '100%';
                    img.style.height = 'auto';
                    img.style.borderRadius = '4px';
                    img.style.display = 'block';
                    img.style.margin = '0 auto';
                    img.onload = () => {
                        previewDiv.innerHTML = '';
                        previewDiv.appendChild(img);
                    };
                    img.onerror = () => {
                        previewDiv.innerHTML = '<p style="color:#e74c3c; padding:20px; text-align:center;"><i class="fas fa-exclamation-circle"></i> Unable to load image</p>';
                    };
                }
                // PDF files
                else if (ext === 'pdf') {
                    previewDiv.innerHTML = `<div style="text-align:center; padding:20px;"><div style="font-size:48px; color:#e74c3c; margin-bottom:10px;"><i class="fas fa-file-pdf"></i></div><p style="margin:10px 0; color:#333;"><strong>${escapeHtml(filename)}</strong></p><p style="color:#999; margin-bottom:15px;">PDF File</p><a href="../${filePath}" target="_blank" style="display:inline-block; background:#e74c3c; color:white; padding:8px 16px; border-radius:4px; text-decoration:none; cursor:pointer;"><i class="fas fa-external-link-alt"></i> View PDF</a></div>`;
                }
                // Text files
                else if (['txt', 'csv', 'json', 'xml'].includes(ext)) {
                    fetch('../' + filePath)
                        .then(res => res.text())
                        .then(content => {
                            const truncated = content.length > 500;
                            const displayContent = truncated ? content.substring(0, 500) : content;
                            previewDiv.innerHTML = `<pre style="background:#fff; padding:10px; border-radius:4px; overflow-x:auto; font-size:12px; line-height:1.4; color:#333; margin:0; white-space:pre-wrap; word-break:break-word;">${escapeHtml(displayContent)}</pre>${truncated ? '<p style="color:#999; text-align:center; margin-top:10px; font-size:12px;">... (file truncated for display)</p>' : ''}`;
                        })
                        .catch(err => {
                            previewDiv.innerHTML = '<p style="color:#e74c3c; padding:20px; text-align:center;"><i class="fas fa-exclamation-circle"></i> Unable to load file content</p>';
                        });
                }
                // Office documents
                else if (['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'].includes(ext)) {
                    const icons = {'doc': 'file-word', 'docx': 'file-word', 'xls': 'file-excel', 'xlsx': 'file-excel', 'ppt': 'file-powerpoint', 'pptx': 'file-powerpoint'};
                    const iconClass = icons[ext] || 'file';
                    previewDiv.innerHTML = `<div style="text-align:center; padding:20px;"><div style="font-size:48px; color:#3498db; margin-bottom:10px;"><i class="fas fa-${iconClass}"></i></div><p style="margin:10px 0; color:#333;"><strong>${escapeHtml(filename)}</strong></p><p style="color:#999; margin-bottom:15px;">${ext.toUpperCase()} Document</p><a href="../${filePath}" download style="display:inline-block; background:#3498db; color:white; padding:8px 16px; border-radius:4px; text-decoration:none; cursor:pointer;"><i class="fas fa-download"></i> Download</a></div>`;
                }
                // Unknown file type
                else {
                    previewDiv.innerHTML = `<div style="text-align:center; padding:20px;"><div style="font-size:48px; color:#95a5a6; margin-bottom:10px;"><i class="fas fa-file"></i></div><p style="margin:10px 0; color:#333;"><strong>${escapeHtml(filename)}</strong></p><p style="color:#999; margin-bottom:15px;">.${ext.toUpperCase()} File</p><a href="../${filePath}" download style="display:inline-block; background:#95a5a6; color:white; padding:8px 16px; border-radius:4px; text-decoration:none; cursor:pointer;"><i class="fas fa-download"></i> Download</a></div>`;
                }
            }

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            function closeUserPanel() {
                document.getElementById('userDetailModal').style.display = 'none';
            }

            function handleAction(action, sellerId) {
                currentAction = action;
                currentSellerId = sellerId;

                const modal = document.getElementById('confirmModal');
                const message = document.getElementById('modal-message');
                const icon = document.getElementById('confirm-icon');
                const reasonContainer = document.getElementById('decline-reason-container');

                if (action === 'approve') {
                    message.textContent = 'Approve this seller?';
                    icon.className = 'fas fa-check-circle';
                    icon.style.color = '#10b981';
                    reasonContainer.style.display = 'none'; // hide textarea
                } else {
                    message.textContent = 'Decline this seller?';
                    icon.className = 'fas fa-times-circle';
                    icon.style.color = '#ef4444';
                    reasonContainer.style.display = 'block'; // show textarea
                }

                modal.style.display = 'flex';
            }

            document.getElementById('cancel-btn').addEventListener('click', function() {
                document.getElementById('confirmModal').style.display = 'none';
            });

            document.getElementById('confirm-btn').addEventListener('click', function() {
                if (!currentSellerId || !currentAction) {
                    alert('Error: Missing seller ID or action');
                    return;
                }

                let body = `seller_id=${encodeURIComponent(currentSellerId)}&action=${encodeURIComponent(currentAction)}`;

                if (currentAction === 'decline') {
                    const reason = document.getElementById('decline-reason').value.trim();
                    if (!reason) {
                        alert('Please provide a reason for declining.');
                        return;
                    }
                    body += `&reason=${encodeURIComponent(reason)}`;
                }

                const confirmBtn = document.getElementById('confirm-btn');
                const originalText = confirmBtn.textContent;
                confirmBtn.textContent = 'Processing...';
                confirmBtn.disabled = true;

                fetch('update_seller_verification.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: body
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            document.getElementById('confirmModal').style.display = 'none';
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while processing your request. Please try again.');
                    })
                    .finally(() => {
                        confirmBtn.textContent = originalText;
                        confirmBtn.disabled = false;
                    });
            });

            window.addEventListener('click', function(e) {
                const userModal = document.getElementById('userDetailModal');
                const confirmModal = document.getElementById('confirmModal');

                if (e.target === userModal) {
                    closeUserPanel();
                }
                if (e.target === confirmModal) {
                    confirmModal.style.display = 'none';
                }
            });
        </script>
</body>

</html>