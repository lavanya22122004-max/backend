<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include "config.php";

// READ JSON BODY (or fallback to form data)
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

// GET VALUES (with casting)
$user_id     = isset($data['user_id']) ? (int)$data['user_id'] : 0;
$name        = isset($data['name']) ? $data['name'] : "";
$age         = isset($data['age']) ? (int)$data['age'] : 0;
$blood_group = isset($data['blood_group']) ? $data['blood_group'] : "";
$contact     = isset($data['contact']) ? $data['contact'] : "";
$height      = isset($data['height_cm']) ? (float)$data['height_cm'] : 0;
$weight      = isset($data['weight_kg']) ? (float)$data['weight_kg'] : 0;

// BASIC VALIDATION
if ($user_id == 0) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID is required"
    ]);
    exit();
}

// CHECK IF DETAILS ALREADY EXIST
$check = $conn->prepare(
    "SELECT id FROM patient_details WHERE user_id = ?"
);
$check->bind_param("i", $user_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {

    // UPDATE
    $stmt = $conn->prepare(
        "UPDATE patient_details 
         SET name=?, age=?, blood_group=?, contact=?, height_cm=?, weight_kg=? 
         WHERE user_id=?"
    );

    $stmt->bind_param(
        "sissddi",
        $name,
        $age,
        $blood_group,
        $contact,
        $height,
        $weight,
        $user_id
    );

    $action = "updated";

} else {

    // INSERT
    $stmt = $conn->prepare(
        "INSERT INTO patient_details 
         (user_id, name, age, blood_group, contact, height_cm, weight_kg)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "isissdd",
        $user_id,
        $name,
        $age,
        $blood_group,
        $contact,
        $height,
        $weight
    );

    $action = "saved";
}

// EXECUTE
if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Patient details $action successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to save patient details"
    ]);
}
?>
