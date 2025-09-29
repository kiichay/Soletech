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
    $name = trim($_POST['name']);
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $billing = trim($_POST['billing']);
    $popular = isset($_POST['popular']) ? 1 : 0;
    $features = isset($_POST['features']) ? array_filter($_POST['features']) : [];

    try {
        $pdo->beginTransaction();

        // Insert into subscription_plans
        $stmt = $pdo->prepare("
            INSERT INTO subscription_plans (name, price, billing, popular)
            VALUES (:name, :price, :billing, :popular)
        ");
        $stmt->execute([
            ':name'    => $name,
            ':price'   => $price,
            ':billing' => $billing,
            ':popular' => $popular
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
                $stmtFeature->execute([
                    ':plan_id' => $planId,
                    ':feature' => trim($feature)
                ]);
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
