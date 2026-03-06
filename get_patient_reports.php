<?php
header('Content-Type: application/json');
require_once 'config.php';

// accept user_id from GET or POST (form-data)
$user_id = 0;
if (isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
} elseif (isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];
}

if ($user_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "user_id is required (send as GET ?user_id= or POST form-data user_id)"
    ]);
    exit;
}

// ensure the user_id belongs to a patient (exists in patient_details)
$chk = $conn->prepare("SELECT id FROM patient_details WHERE user_id = ? LIMIT 1");
$chk->bind_param('i', $user_id);
$chk->execute();
$chkRes = $chk->get_result();
if ($chkRes->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "user_id is not a patient or has no patient profile"
    ]);
    exit;
}

// Query returns one row per unique file_path (keeps the latest upload for duplicates)
$sql = "SELECT pr.id, pr.user_id, pr.file_name, pr.original_name, pr.file_path, pr.uploaded_at
        FROM patient_reports pr
        INNER JOIN (
            SELECT file_path, MAX(uploaded_at) AS latest
            FROM patient_reports
            WHERE user_id = ?
            GROUP BY file_path
        ) latest ON pr.file_path = latest.file_path AND pr.uploaded_at = latest.latest
        WHERE pr.user_id = ?
        ORDER BY pr.uploaded_at DESC";

$stmt = $conn->prepare($sql);
// bind user_id twice (for subquery and outer WHERE)
$stmt->bind_param('ii', $user_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();

$reports = [];

// build base URL to file (e.g. http://localhost/pregcare/)
$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$baseUrl = $scheme . '://' . $host . $scriptDir . '/';

while ($row = $res->fetch_assoc()) {
    $row['file_url'] = $baseUrl . $row['file_path'];
    $reports[] = $row;
}

echo json_encode([
    'status' => 'success',
    'data' => $reports
]);

?>
