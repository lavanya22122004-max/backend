<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include "config.php";

// CHECK REQUEST METHOD
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request method"
    ]);
    exit();
}

// GET FORM DATA
$username         = $_POST['username'] ?? '';   // email
$new_password     = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// VALIDATION
if (empty($username) || empty($new_password) || empty($confirm_password)) {
    echo json_encode([
        "status" => "error",
        "message" => "All fields are required"
    ]);
    exit();
}

// PASSWORD MATCH
if ($new_password !== $confirm_password) {
    echo json_encode([
        "status" => "error",
        "message" => "Passwords do not match"
    ]);
    exit();
}

// CHECK USER EXISTS
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $username);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "User not found"
    ]);
    exit();
}

// HASH NEW PASSWORD
$hashedPassword = password_hash($new_password, PASSWORD_BCRYPT);

// UPDATE PASSWORD
$update = $conn->prepare(
    "UPDATE users SET password = ? WHERE email = ?"
);
$update->bind_param("ss", $hashedPassword, $username);

if ($update->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Password reset successful"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Password reset failed"
    ]);
}
?>
