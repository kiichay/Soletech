<?php
$host = "localhost";
$user = "root";
$pass = "1234";
$db   = "capstone";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode(["error" => "Database connection failed: " . $conn->connect_error]));
}
