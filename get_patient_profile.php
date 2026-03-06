<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

include "config.php";

// read user_id from GET or JSON body
// Accept user_id from multiple sources: GET param, POST form, JSON body, REQUEST, headers, or multipart raw body
$user_id = 0;
if (isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
} elseif (isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];
} elseif (isset($_REQUEST['user_id'])) {
    $user_id = (int)$_REQUEST['user_id'];
} else {
    $raw = file_get_contents('php://input');
    $data = @json_decode($raw, true);
    if (is_array($data) && isset($data['user_id'])) {
        $user_id = (int)$data['user_id'];
    } else {
        // check common headers (e.g., X-User-Id or User-Id)
        if (function_exists('getallheaders')) {
            $hdrs = getallheaders();
            foreach ($hdrs as $k => $v) {
                $lk = strtolower($k);
                if ($lk === 'x-user-id' || $lk === 'user-id' || $lk === 'user_id') {
                    $user_id = (int)$v;
                    break;
                }
            }
        }

        // If still empty, attempt to extract from multipart/form-data raw body
        if ($user_id === 0 && !empty($raw)) {
            // look for name="user_id" followed by CRLF CRLF then the value
            if (preg_match('/name="user_id"\r\n\r\n([^\r\n]+)/', $raw, $m)) {
                $user_id = (int)trim($m[1]);
            } elseif (preg_match('/name=\\"user_id\\"\r\n\r\n([^\r\n]+)/', $raw, $m)) {
                $user_id = (int)trim($m[1]);
            }
        }
    }
}

if ($user_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID is required. Provide ?user_id=3 or POST/JSON {\"user_id\":3} or form field user_id=3.\nIf you're sending FormData from JS/Swift, ensure the request method is POST and the field name is 'user_id'. You can also send header 'X-User-Id: 3'.",
        "debug_hint" => [
            "method" => $_SERVER['REQUEST_METHOD'],
            "has_get" => !empty($_GET),
            "has_post" => !empty($_POST),
            "content_type" => isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : null
        ]
    ]);
    exit();
}

$sql = "SELECT u.id AS user_id, u.role, u.full_name, u.email, u.phone,
           u.profile_image,
           p.id AS patient_id, p.name, p.age, p.blood_group, p.contact, p.height_cm, p.weight_kg
        FROM users u
        LEFT JOIN patient_details p ON u.id = p.user_id
        WHERE u.id = ? LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // normalize patient fields when null
    $patient = [
        'patient_id' => $row['patient_id'] ? (int)$row['patient_id'] : null,
        'name' => $row['name'] ?? '',
        'age' => isset($row['age']) ? (int)$row['age'] : null,
        'blood_group' => $row['blood_group'] ?? '',
        'contact' => $row['contact'] ?? '',
        'height_cm' => isset($row['height_cm']) ? (float)$row['height_cm'] : null,
        'weight_kg' => isset($row['weight_kg']) ? (float)$row['weight_kg'] : null,
    ];

    $user = [
        'user_id' => (int)$row['user_id'],
        'role' => $row['role'],
        'full_name' => $row['full_name'],
        'email' => $row['email'],
        'phone' => $row['phone'],
        'profile_image' => $row['profile_image'] ?? null
    ];

    echo json_encode(["status" => "success", "data" => ["user" => $user, "patient" => $patient]]);
} else {
    echo json_encode(["status" => "error", "message" => "User not found"]);
}

?>
