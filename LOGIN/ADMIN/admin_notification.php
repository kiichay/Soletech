<!DOCTYPE html>
<html>
<link rel="stylesheet" href="css/admin.css">
<link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<body>
    <div class="bar-home">
        <h1>Notification</h1>
        <div class="search-box">
            <input type="text" placeholder="Search">
            <i class="fa fa-search"></i>
        </div>
        <i class="fa fa-user-circle-o" style="font-size:70px"></i>
    </div>

    <div class="nav-bar">
        <img src="images/logo.png" alt="Logo" style="width: 15vw; height: fit-content;">
        <a href="admin_users.php">Users</a>
        <a href="admin_verification.php">Verification</a>
        <a href="admin_subscription.php">Subscription</a>
        <a href="admin_notification.php" class="active">Notification</a>
        <a href="admin_logout.php" style=" position: absolute; bottom: 5%; padding-right: 40%;">Logout</a></a>
    </div>

    <div class="users-section">
        <div class="function-buttons">
            <button style="display:flex; position:absolute; padding: 10px; font-size: 20px; border: none; background-color: #ffffffec;">Seller</button>
            <button style="display:flex; position:absolute; padding: 10px; font-size: 20px; left: 7%; border: none; background-color: #ffffffec;">Buyer</button>
        </div>
    </div>
</body>

</html>