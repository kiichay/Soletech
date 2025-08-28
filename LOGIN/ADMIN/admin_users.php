<!DOCTYPE html>
<html>
<head>
<link rel="stylesheet" href="css/admin.css">
<link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<script src="admin_users.js"></script>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <div class="bar-home">
        <h1>Users</h1>
        <div class="search-box">
            <input type="text" placeholder="Search">
            <i class="fa fa-search"></i>
        </div>
        <i class="fa fa-user-circle-o" style="font-size:70px"></i>
    </div>

    <div class="nav-bar">
        <img src="images/logo.png" alt="Logo" style="width: 15vw; height: fit-content;">
        <a href="admin_users.php" class="active">Users</a>
        <a href="admin_verification.php">Verification</a>
        <a href="admin_subscription.php">Subscription</a>
        <a href="admin_notification.php">Notification</a>
        <a href="admin_logout.php" style=" position: absolute; bottom: 5%; padding-right: 40%;">Logout</a></a>
    </div>

    <div class="users-section">
        <div class="function-buttons" style="margin-bottom: 50px;">
            <a href="?type=seller"><button id="seller-button" style="display:flex; position:absolute; padding: 10px; font-size: 20px; border: none; background-color: #ffffffec; border-radius: 10px; cursor: pointer;">Seller</button></a>
            <a href="?type=buyer"><button id="buyer-button" style="display:flex; position:absolute; padding: 10px; font-size: 20px; left: 10%; border: none; background-color: #ffffffec; border-radius: 10px; cursor: pointer;">Buyer</button></a>
        </div>

        <?php
        $type = $_GET['type'] ?? 'seller'; // Default to seller if not specified

        $servername = "localhost";
        $username = "root";
        $password = "1234";
        $dbname = "capstone";

        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        if ($type === 'seller') {
            $sql = "SELECT * FROM seller e 
            LEFT JOIN seller_verification s ON s.seller_id = e.seller_id 
            LEFT JOIN admin a ON a.admin_id = s.VERIFIED_BY";
        } else {
            $sql = "SELECT * FROM buyer";
        }
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            echo "<table class='seller-table'>";
            echo "<tr><th>Image</th><th>Firstname</th><th>Lastname</th><th>Contact</th></tr>";

            while ($row = $result->fetch_assoc()) {
                $data = [
                    'username' => $row[$type === 'seller' ? 'SELLER_USERNAME' : 'BUYER_USERNAME'],
                    'firstname' => $row[$type === 'seller' ? 'SELLER_FIRSTNAME' : 'BUYER_FIRSTNAME'],
                    'lastname' => $row[$type === 'seller' ? 'SELLER_LASTNAME' : 'BUYER_LASTNAME'],
                    'contact' => $row[$type === 'seller' ? 'SELLER_CONTACTNUMBER' : 'BUYER_CONTACTNUMBER'],
                    'address' => $row[$type === 'seller' ? 'SELLER_ADDRESS' : 'BUYER_ADDRESS'],
                    'image' => './uploads/' . $row[$type === 'seller' ? 'SELLER_PROFILEIMAGE' : 'BUYER_PROFILEIMAGE'],
                    'id' => $row[$type === 'seller' ? 'SELLER_ID' : 'BUYER_ID'],
                    'middle' => $row[$type === 'seller' ? 'SELLER_MIDDLEINITIAL' : 'BUYER_MIDDLEINITIAL'],
                    'password' => $row[$type === 'seller' ? 'SELLER_PASSWORD' : 'BUYER_PASSWORD'],
                ];

                if ($type === 'seller') {
                    $data['verified'] = (isset($row['IS_VERIFIED']) && $row['IS_VERIFIED']) ? 1 : 0;
                    $data['verifiedby'] = $row['ADMIN_USERNAME'] ?? '';
                    $data['verifiedat'] = $row['VERIFIED_AT'] ?? '';
                }

                $json = htmlspecialchars(json_encode($data));

                echo "<tr onclick='showUserPanel($json)'>";
                echo "<td><img class='seller-image' src='./uploads/" . ($type === 'seller' ? $row["SELLER_PROFILEIMAGE"] : $row["BUYER_PROFILEIMAGE"]) . "' alt='Image'>";
                echo "<td>" . htmlspecialchars($row[$type === 'seller' ? "SELLER_FIRSTNAME" : "BUYER_FIRSTNAME"]) . "</td>";
                echo "<td>" . htmlspecialchars($row[$type === 'seller' ? "SELLER_LASTNAME" : "BUYER_LASTNAME"]) . "</td>";
                echo "<td>" . htmlspecialchars($row[$type === 'seller' ? "SELLER_CONTACTNUMBER" : "BUYER_CONTACTNUMBER"]) . "</td>";
                echo "</tr>";
            }

            echo "</table>";
        } else {
            echo "No " . htmlspecialchars($type) . "s found.";
        }

        $conn->close();
        ?>
        <div id="userDetailPanel" class="user-detail-panel">
            <button class="close-btn" onclick="closeUserPanel()">
                <</button>
                    <div class="user-detail-content">
                        <div class="user-info">
                            <p><strong>ID:</strong> <span id="detail-id" style="margin-left: 32%;"></span></p>
                            <p><strong>Password:</strong> <span id="detail-password" style="margin-left: 22%;"></span></p>
                            <p><strong>Username:</strong> <span id="detail-username" style="margin-left: 21.3%;"></span></p>
                            <p><strong>Firstname:</strong> <span id="detail-firstname" style="margin-left: 21.7%;"></span></p>
                            <p><strong>Lastname:</strong> <span id="detail-lastname" style="margin-left: 21.7%;"></span></p>
                            <p><strong>Middle Initial:</strong> <span id="detail-middleinit" style="margin-left: 18%;"></span></p>
                            <p><strong>Contact Number:</strong> <span id="detail-contactnum" style="margin-left: 12%;"></span></p>
                            <p><strong>Address:</strong> <span id="detail-address" style="margin-left: 23.8%;"></span></p>
                        </div>
                        <div class="user-image-container">
                            <img id="detail-image" src="" alt="Profile Image">
                        </div>
                        <div class="verified">
                            <img id="verified-user" src="" alt="Not Verified">
                        </div>
                        <div class="verifiedBy" >
                            <p><strong>Verified By:</strong> <span id="detail-verifiedBy" style="margin-left: 14.2%; "></span></p>
                            <p><strong>Verified Date:</strong> <span id="detail-verifiedDate" style="margin-left: 9%; "></span></p>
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
        document.getElementById('detail-verifiedBy').innerText = data.verifiedby;
        document.getElementById('detail-verifiedDate').innerText = data.verifiedat;


        // Show or hide verified icon
        const verifiedIcon = document.getElementById('verified-user');
        const verifiedUser = document.getElementById('detail-image');
        const verifiedBy = document.getElementsByClassName('verifiedBy')[0];
        verifiedUser.style.border = '3px solid #cccccc';
        if (data.verified === 1) {
            verifiedIcon.src = './images/verified-icon.png';
            verifiedIcon.style.display = 'block';
            verifiedUser.style.border = '3px solid #4b9deb';
            verifiedBy.style.display = 'block';
        } else {
            verifiedIcon.style.display = 'none';
            verifiedBy.style.display = 'none';
        }

        // Show the panel
        document.getElementById('userDetailPanel').style.display = 'block';
    }

    function closeUserPanel() {
        document.getElementById('userDetailPanel').style.display = 'none';
    }
</script>