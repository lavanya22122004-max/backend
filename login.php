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
$role     = $_POST['role'] ?? '';
$email    = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// VALIDATION
if (empty($role) || empty($email) || empty($password)) {
    echo json_encode([
        "status" => "error",
        "message" => "Role, email and password are required"
    ]);
    exit();
}

// CHECK USER
$stmt = $conn->prepare(
    "SELECT id, full_name, password, role 
     FROM users 
     WHERE email = ? AND role = ?"
);

$stmt->bind_param("ss", $email, $role);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid login credentials"
    ]);
    exit();
}

$user = $result->fetch_assoc();

// VERIFY PASSWORD
if (!password_verify($password, $user['password'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Incorrect password"
    ]);
    exit();
}

// SUCCESS RESPONSE
echo json_encode([
    "status" => "success",
    "message" => "Login successful",
    "data" => [
        "user_id"   => $user['id'],
        "full_name"=> $user['full_name'],
        "role"     => $user['role']
    ]
]);
?>
