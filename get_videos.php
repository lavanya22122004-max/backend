<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once "config.php";

$sql = "SELECT id, title, video_path, created_at FROM videos ORDER BY created_at DESC";
$result = $conn->query($sql);

$videos = [];

while ($row = $result->fetch_assoc()) {
    // build full URL for video playback
    $row['video_url'] = "http://localhost/pregcare/" . $row['video_path'];
    $videos[] = $row;
}

echo json_encode([
    "status" => "success",
    "count" => count($videos),
    "data" => $videos
]);
?>
