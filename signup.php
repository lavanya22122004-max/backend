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
$role             = $_POST['role'] ?? '';
$full_name        = $_POST['full_name'] ?? '';
$email            = $_POST['email'] ?? '';
$phone            = $_POST['phone'] ?? '';
$password         = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// VALIDATION
if (
    empty($role) ||
    empty($full_name) ||
    empty($email) ||
    empty($phone) ||
    empty($password) ||
    empty($confirm_password)
) {
    echo json_encode([
        "status" => "error",
        "message" => "All fields are required"
    ]);
    exit();
}

// PASSWORD MATCH
if ($password !== $confirm_password) {
    echo json_encode([
        "status" => "error",
        "message" => "Passwords do not match"
    ]);
    exit();
}

// CHECK EMAIL EXISTS
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Email already exists"
    ]);
    exit();
}

// HASH PASSWORD
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// INSERT DATA
$stmt = $conn->prepare(
    "INSERT INTO users (role, full_name, email, phone, password)
     VALUES (?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "sssss",
    $role,
    $full_name,
    $email,
    $phone,
    $hashedPassword
);

if ($stmt->execute()) {
    $userId = $conn->insert_id;
    echo json_encode([
        "status" => "success",
        "message" => "Account created successfully",
        "user_id" => $userId
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Signup failed"
    ]);
}
?>
