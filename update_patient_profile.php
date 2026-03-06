<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, PUT");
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

$full_name = isset($data['full_name']) ? $data['full_name'] : null;
$phone = isset($data['phone']) ? $data['phone'] : null;

$p_name = isset($data['name']) ? $data['name'] : null;
$p_age = isset($data['age']) ? (int)$data['age'] : null;
$p_blood = isset($data['blood_group']) ? $data['blood_group'] : null;
$p_contact = isset($data['contact']) ? $data['contact'] : null;
$p_height = isset($data['height_cm']) ? (float)$data['height_cm'] : null;
$p_weight = isset($data['weight_kg']) ? (float)$data['weight_kg'] : null;

// Ensure profile_image column exists (add if missing)
$colRes = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_image'");
if ($colRes && $colRes->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL");
}

// Handle uploaded profile image (multipart/form-data)
$profile_image = null;
if (isset($_FILES) && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
    $upload = $_FILES['profile_image'];
    $tmpName = $upload['tmp_name'];
    $origName = basename($upload['name']);
    $ext = pathinfo($origName, PATHINFO_EXTENSION);
    $targetDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profile_images';
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $newName = uniqid('avatar_') . ($ext ? '.' . $ext : '');
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $newName;
    if (move_uploaded_file($tmpName, $targetPath)) {
        // store relative path
        $profile_image = 'uploads/profile_images/' . $newName;
    }
}

// Start transaction
$conn->begin_transaction();
try {
    // update users
    if ($full_name !== null || $phone !== null || $profile_image !== null) {
        $fields = [];
        $types = '';
        $values = [];
        if ($full_name !== null) { $fields[] = 'full_name = ?'; $types .= 's'; $values[] = $full_name; }
        if ($phone !== null) { $fields[] = 'phone = ?'; $types .= 's'; $values[] = $phone; }
        if ($profile_image !== null) { $fields[] = 'profile_image = ?'; $types .= 's'; $values[] = $profile_image; }
        $types .= 'i';
        $values[] = $user_id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
    }

    // check if patient_details exists
    $chk = $conn->prepare("SELECT id FROM patient_details WHERE user_id = ?");
    $chk->bind_param('i', $user_id);
    $chk->execute();
    $chk->store_result();

    if ($chk->num_rows > 0) {
        // update
        $sql = "UPDATE patient_details SET name=?, age=?, blood_group=?, contact=?, height_cm=?, weight_kg=? WHERE user_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sissddi', $p_name, $p_age, $p_blood, $p_contact, $p_height, $p_weight, $user_id);
        $stmt->execute();
    } else {
        // insert
        $sql = "INSERT INTO patient_details (user_id, name, age, blood_group, contact, height_cm, weight_kg) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('isissdd', $user_id, $p_name, $p_age, $p_blood, $p_contact, $p_height, $p_weight);
        $stmt->execute();
    }

    $conn->commit();
    echo json_encode(["status" => "success", "message" => "Profile updated successfully"]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => "Failed to update profile", "error" => $e->getMessage()]);
}

?>
