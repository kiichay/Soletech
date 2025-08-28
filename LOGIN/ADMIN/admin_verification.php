<!DOCTYPE html>
<html>
<link rel="stylesheet" href="css/admin_verification.css">
<link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<body>
    <div class="bar-home">
        <h1>Verification</h1>
        <div class="search-box">
            <input type="text" placeholder="Search">
            <i class="fa fa-search"></i>
        </div>
        <i class="fa fa-user-circle-o" style="font-size:70px"></i>
    </div>

    <div class="nav-bar">
        <img src="images/logo.png" alt="Logo" style="width: 15vw; height: fit-content;">
        <a href="admin_users.php">Users</a>
        <a href="admin_verification.php" class="active">Verification</a>
        <a href="admin_subscription.php">Subscription</a>
        <a href="admin_notification.php">Notification</a>
        <a href="admin_logout.php" style=" position: absolute; bottom: 5%; padding-right: 40%;">Logout</a></a>
    </div>

    <div class="verification_users-section">
        <?php

        $servername = "localhost";
        $username = "root";
        $password = "1234";
        $dbname = "capstone";

        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        $sql = "SELECT * FROM seller s
        LEFT JOIN seller_verification sv 
        ON s.seller_id = sv.seller_id
        WHERE sv.IS_VERIFIED = 0 OR sv.VERIFIED_BY IS NULL;";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            echo "<table class='seller-table'>";
            echo "<tr><th>Image</th><th>Firstname</th><th>File</th><th>Action</th></tr>";

            while ($row = $result->fetch_assoc()) {
                $json = htmlspecialchars(json_encode([
                    'username' => $row['SELLER_USERNAME'],
                    'firstname' => $row['SELLER_FIRSTNAME'],
                    'lastname' => $row['SELLER_LASTNAME'],
                    'contact' => $row['SELLER_CONTACTNUMBER'],
                    'address' => $row['SELLER_ADDRESS'],
                    'image' => './uploads/' . $row['SELLER_PROFILEIMAGE'],
                    'id' => $row['SELLER_ID'],
                    'middle' => $row['SELLER_MIDDLEINITIAL'],
                    'password' => $row['SELLER_PASSWORD'],
                    'legitimacy' => $row['SELLER_LEGITIMACY'],
                    'legit' => $row['SELLER_LEGITIMACY']
                ]));

                echo "<tr onclick='showUserPanel($json)'>";
                echo "<td><img class='seller-image' data-id='" . $row['SELLER_ID'] . "' src='./uploads/" . ($row["SELLER_PROFILEIMAGE"]) . "' alt='Image'></td>";
                echo "<td>" . htmlspecialchars($row["SELLER_FIRSTNAME"]) . "</td>";
                echo "<td>" . htmlspecialchars($row["SELLER_LEGITIMACY"] ?? 'NO FILE') . "</td>";
                echo '<td>
     <button class="approve-btn" style="font-size:25px; color: green; border-radius: 10px; border: none;">
        <i class="fa fa-check-circle"></i>
    </button>
    <button class="decline-btn" style="font-size:25px; margin-left: 20px; color: red; border-radius: 10px; border: none;">
        <i class="fa fa-times-circle"></i>
    </button>
</td>';
                echo "</tr>";
            }

            echo "</table>";
        } else {
            echo "No Sellers found.";
        }

        $conn->close();
        ?>

        <div id="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:999;">
            <div style="position: absolute; top: 20%; left: 40%; background:white; padding:20px; border-radius:10px; width:300px; margin:100px auto; text-align:center; font-weight: 800;">
                <p id="modal-message" style="font-size:20px; font-family:Poppins;"></p>
                <button id="confirm-btn" style="margin-right:10px; border-radius: 20px; background-color: green; padding: 10px 20px 10px; border: none; color: white; cursor: pointer;">Yes</button>
                <button id="cancel-btn" style="margin-bottom: 10px; border-radius: 20px; background-color: red; padding: 10px 20px 10px; border: none; color: white; cursor: pointer;">Cancel</button>
            </div>
        </div>


        <div id="userDetailPanel" class="user-detail-panel">
            <button class="close-btn" onclick="closeUserPanel()">
                <</button>
                    <div class="user-detail-content">
                        <div class="user-info">
                            <p><strong>ID:</strong> <span id="detail-id" style="margin-left: 30%;"></span></p>
                            <p><strong>Password:</strong> <span id="detail-password" style="margin-left: 22%;"></span></p>
                            <p><strong>Username:</strong> <span id="detail-username" style="margin-left: 21.3%;"></span></p>
                            <p><strong>Firstname:</strong> <span id="detail-firstname" style="margin-left: 21.7%;"></span></p>
                            <p><strong>Lastname:</strong> <span id="detail-lastname" style="margin-left: 21.7%;"></span></p>
                            <p><strong>Middle Initial:</strong> <span id="detail-middleinit" style="margin-left: 18.2%;"></span></p>
                            <p><strong>Contact Number:</strong> <span id="detail-contactnum" style="margin-left: 12.5%;"></span></p>
                            <p><strong>Address:</strong> <span id="detail-address" style="margin-left: 23.8%;"></span></p>
                            <p><strong>Legitimacy:</strong> <span id="detail-legitimacy" style="margin-left: 20.8%;"></span></p>
                        </div>
                        <div class="user-image-container">
                            <img id="detail-image" src="" alt="Profile Image">
                        </div>
                    </div>
        </div>

    </div>
</body>

</html>

<script>
    function showUserPanel(data) {
        // Fill in the details
        document.getElementById('detail-username').innerText = data.username;
        document.getElementById('detail-firstname').innerText = data.firstname;
        document.getElementById('detail-lastname').innerText = data.lastname;
        document.getElementById('detail-contactnum').innerText = data.contact;
        document.getElementById('detail-address').innerText = data.address;
        document.getElementById('detail-image').src = data.image;
        document.getElementById('detail-id').innerText = data.id;
        document.getElementById('detail-middleinit').innerText = data.middle;
        document.getElementById('detail-password').innerText = data.password;
        if (!data.legitimacy || data.legitimacy === "null") {
            document.getElementById('detail-legitimacy').innerText = "NO FILE";
        } else {
            document.getElementById('detail-legitimacy').innerHTML = `
        <a href="${data.legitimacy}" download target="_blank" style="text-decoration: none; color: #4b9deb;">
            Download File
        </a>`;
        }

        // Show the panel
        document.getElementById('userDetailPanel').style.display = 'block';
    }

    function closeUserPanel() {
        document.getElementById('userDetailPanel').style.display = 'none';
    }

    document.addEventListener("DOMContentLoaded", function() {
        const modal = document.getElementById("modal");
        const modalMessage = document.getElementById("modal-message");
        const cancelBtn = document.getElementById("cancel-btn");
        const confirmBtn = document.getElementById("confirm-btn");

        let currentAction = null;
        let currentSellerId = null;

        document.addEventListener("click", function(e) {
            if (e.target.closest(".approve-btn")) {
                e.stopPropagation();
                currentAction = "approve";
                currentSellerId = e.target.closest("tr").querySelector("td:nth-child(1) img").dataset.id;
                modalMessage.textContent = "APPROVE SELLER?";
                modal.style.display = "block";
                document.getElementById('userDetailPanel').style.display = 'none';
            }
            if (e.target.closest(".decline-btn")) {
                e.stopPropagation();
                currentAction = "decline";
                currentSellerId = e.target.closest("tr").querySelector("td:nth-child(1) img").dataset.id;
                modalMessage.textContent = "DECLINE SELLER?";
                modal.style.display = "block";
                document.getElementById('userDetailPanel').style.display = 'none';
            }
        });

        cancelBtn.addEventListener("click", function() {
            modal.style.display = "none";
        });

        confirmBtn.addEventListener("click", function() {
            if (!currentSellerId || !currentAction) return;

            fetch("update_seller_verification.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: `seller_id=${encodeURIComponent(currentSellerId)}&action=${encodeURIComponent(currentAction)}`
                })
                .then(res => res.text())
                .then(data => {
                    alert(data);
                    modal.style.display = "none";
                    location.reload(); // refresh to see updated list
                })
                .catch(err => console.error(err));
        });
    });
</script>