<?php
header('Content-Type: application/json');
require_once "config.php";

$title = $_POST['title'] ?? '';

if ($title == '' || !isset($_FILES['video'])) {
    echo json_encode(["status" => "error", "message" => "Missing data"]);
    exit;
}

$uploadDir = __DIR__ . "/uploads/videos/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$originalName = $_FILES['video']['name'];
$safeName = preg_replace("/[^a-zA-Z0-9\._-]/", "_", $originalName);
$videoName = time() . "_" . $safeName;

$videoTmp  = $_FILES['video']['tmp_name'];
$videoPath = $uploadDir . $videoName;
$dbPath    = "uploads/videos/" . $videoName;

if (!move_uploaded_file($videoTmp, $videoPath)) {
    echo json_encode([
        "status" => "error",
        "message" => "Upload failed"
    ]);
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO videos (title, video_path) VALUES (?, ?)"
);
$stmt->bind_param("ss", $title, $dbPath);
$stmt->execute();

echo json_encode([
    "status" => "success",
    "message" => "Video uploaded successfully"
]);
?>
