<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "pregcare";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed"
    ]);
    exit();
}
?>
