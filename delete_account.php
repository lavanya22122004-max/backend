<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

include "config.php";

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$user_id = isset($data['user_id']) ? (int)$data['user_id'] : 0;
if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "User ID is required"]);
    exit();
}

// try to remove stored profile image if present
$colRes = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_image'");
if ($colRes && $colRes->num_rows > 0) {
    $sel = $conn->prepare("SELECT profile_image FROM users WHERE id = ? LIMIT 1");
    $sel->bind_param('i', $user_id);
    $sel->execute();
    $res = $sel->get_result();
    if ($row = $res->fetch_assoc()) {
        $img = $row['profile_image'];
        if ($img) {
            // normalize path if stored as uploads/... or uploads/profile_images/...
            $path = __DIR__ . DIRECTORY_SEPARATOR . $img;
            if (!file_exists($path)) {
                // try profile_images subfolder
                $path = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profile_images' . DIRECTORY_SEPARATOR . basename($img);
            }
            if (file_exists($path)) @unlink($path);
        }
    }
}

$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Account deleted successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to delete account"]);
}

?>
