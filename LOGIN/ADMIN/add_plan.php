<?php
session_start();

$host = 'localhost';
$dbname = 'capstone';
$username = 'root';
$password = '1234';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $name        = trim($_POST['name'] ?? '');
    $price       = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $billing     = trim($_POST['billing'] ?? '');
    $popular     = isset($_POST['popular']) ? 1 : 0;
    $description = trim($_POST['description'] ?? '');
    $features    = isset($_POST['features']) ? array_filter(array_map('trim', $_POST['features'])) : [];

    // Validate required fields
    if ($name === '' || $billing === '' || empty($features)) {
        $_SESSION['error'] = "Please fill in all required fields and add at least one feature.";
        header("Location: admin_subscription3.php");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Insert into subscription_plans (add description)
        $stmt = $pdo->prepare("
            INSERT INTO subscription_plans (name, price, billing, popular, description)
            VALUES (:name, :price, :billing, :popular, :description)
        ");
        $stmt->execute([
            ':name'        => $name,
            ':price'       => $price,
            ':billing'     => $billing,
            ':popular'     => $popular,
            ':description' => $description
        ]);

        // Get the last inserted plan ID
        $planId = $pdo->lastInsertId();

        // Insert features into subscription_features
        if (!empty($features)) {
            $stmtFeature = $pdo->prepare("
                INSERT INTO subscription_features (plan_id, feature)
                VALUES (:plan_id, :feature)
            ");
            foreach ($features as $feature) {
                if ($feature !== '') {
                    $stmtFeature->execute([
                        ':plan_id' => $planId,
                        ':feature' => $feature
                    ]);
                }
            }
        }

        $pdo->commit();

        $_SESSION['success'] = "Subscription plan added successfully!";
        header("Location: admin_subscription.php");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error adding plan: " . $e->getMessage();
        header("Location: admin_subscription.php");
        exit;
    }
}
