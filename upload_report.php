<?php
header('Content-Type: application/json');
require_once 'config.php';

// check user_id
$user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
if ($user_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "user_id is required"
    ]);
    exit;
}

// check file
if (!isset($_FILES['report'])) {
    echo json_encode([
        "status" => "error",
        "message" => "No file uploaded. Use form-data key 'report'."
    ]);
    exit;
}

$file = $_FILES['report'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "status" => "error",
        "message" => "File upload error"
    ]);
    exit;
}

// validate file type
$allowedExt = ['pdf','jpg','jpeg','png','gif'];
$origName = $file['name'];
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

if (!in_array($ext, $allowedExt)) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid file type"
    ]);
    exit;
}

// create upload directory
$uploadDir = __DIR__ . '/uploads/reports/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// move file
$newFileName = time() . '_' . uniqid() . '.' . $ext;
$destPath = $uploadDir . $newFileName;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to save file"
    ]);
    exit;
}

// save in DB
$relativePath = 'uploads/reports/' . $newFileName;
$stmt = $conn->prepare(
    "INSERT INTO patient_reports (user_id, file_name, original_name, file_path)
     VALUES (?, ?, ?, ?)"
);
$stmt->bind_param('isss', $user_id, $newFileName, $origName, $relativePath);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Report uploaded successfully",
        "data" => [
            "user_id" => $user_id,
            "file_name" => $newFileName,
            "original_name" => $origName,
            "path" => $relativePath
        ]
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Database insert failed"
    ]);
}
?>
