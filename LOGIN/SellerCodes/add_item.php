<?php

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize input data
    $name = $_POST['item_name'];  
    $description = $_POST['item_description'];  
    $category = $_POST['item_category'];  
    $price = $_POST['item_price'];  
    $color = $_POST['item_color'];  
    $size = implode(',', $_POST['item_size']);  
    $shipping_fee = $_POST['shipping_fee'];
    $wholesale = $_POST['wholesale_price']; 
    
    // Image Upload Logic (if needed)
    $targetDir = "uploads/";  // Folder to store images
    $fileName = basename($_FILES["image"]["name"]);
    $targetFile = $targetDir . $fileName;

    // Move uploaded file to the uploads folder
    move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile);

    // Database Insert Query
    $sql = "INSERT INTO items (item_name, item_description, item_category, item_price, item_stock, item_color, item_size, shipping_fee, wholesale_price, seller_id, image) 
            VALUES ('$name', '$description', '$category', '$price', '0', '$color', '$size', '$shipping_fee', '$wholesale', '$seller_id', '$fileName')";

    if ($conn->query($sql) === TRUE) {
        logActivity(
            $_SESSION['user_id'],
            'seller',
            $_SESSION['username'] ?? 'Unknown',
            'Add Item',
            'Seller added new item: ' . $name,
            'My Items Page',
            'success'
        );
        echo "New item added successfully!";
        header("Location: myitems.php");  // Redirect back to index.php after successful addition
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
} 
?>
