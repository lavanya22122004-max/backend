<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php'; // provides $conn (mysqli)

// Usage: GET get_bp_assessment.php?assessment_id=123&doctor_id=1
$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : null;
$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : null;

if (!$assessment_id || !$doctor_id) { http_response_code(400); echo json_encode(['error'=>'assessment_id and doctor_id required']); exit; }

// verify doctor role
$stmt = $conn->prepare("SELECT role, full_name FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $doctor_id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
if (!$user) { http_response_code(404); echo json_encode(['error'=>'doctor_not_found']); exit; }
$role = strtolower($user['role']);
if (strpos($role, 'doctor') === false) { http_response_code(403); echo json_encode(['error'=>'only_doctor_allowed']); exit; }

// fetch assessment
$sql = "SELECT a.*, u.full_name AS patient_name FROM patient_bp_assessments a
        LEFT JOIN users u ON u.id = a.patient_id
        WHERE a.id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $assessment_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
if (!$row) { http_response_code(404); echo json_encode(['error'=>'not_found']); exit; }

$response = [
    'assessment_id' => (int)$row['id'],
    'patient_id' => (int)$row['patient_id'],
    'patient_name' => $row['patient_name'],
    'bpRange' => $row['bp_range'],
    'headache' => (bool)$row['headache'],
    'swelling' => (bool)$row['swelling'],
    'visionIssue' => (bool)$row['vision_issues'],
    'systolic' => $row['systolic'],
    'diastolic' => $row['diastolic'],
    'doctor_note' => $row['doctor_note'],
    'status' => $row['status'],
    'created_at' => $row['created_at'],
    'updated_at' => $row['updated_at'],
    'review_history' => $row['review_history']
];

echo json_encode(['success'=>true,'data'=>$response]);

// Example fetch curl:
// curl "http://localhost/pregcare/get_bp_assessment.php?assessment_id=123&doctor_id=1"

?>
