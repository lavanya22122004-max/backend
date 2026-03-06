<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php'; // provides $conn (mysqli)

// Expect form-data (multipart/form-data) or application/x-www-form-urlencoded
$patient_id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
$assessment_id = isset($_POST['assessment_id']) ? (int)$_POST['assessment_id'] : null; // optional for update
$bp_range = isset($_POST['bp_range']) ? trim($_POST['bp_range']) : '';
$headache = isset($_POST['headache']) ? (int)$_POST['headache'] : 0;
$swelling = isset($_POST['swelling']) ? (int)$_POST['swelling'] : 0;
$vision_issues = isset($_POST['vision_issues']) ? (int)$_POST['vision_issues'] : 0;
$systolic = isset($_POST['systolic']) ? trim($_POST['systolic']) : null;
$diastolic = isset($_POST['diastolic']) ? trim($_POST['diastolic']) : null;

if (!$patient_id || $bp_range === '') { http_response_code(400); echo json_encode(['error'=>'patient_id and bp_range required']); exit; }

// Basic role check: ensure the supplied user exists and is a Patient
$stmt = $conn->prepare("SELECT role, full_name FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $patient_id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
if (!$user) { http_response_code(404); echo json_encode(['error'=>'patient_not_found']); exit; }
$role = strtolower($user['role']);
if (strpos($role, 'patient') === false) { http_response_code(403); echo json_encode(['error'=>'only_patient_allowed']); exit; }

// If no explicit assessment_id provided, attempt to reuse an existing pending assessment
// with the same bp_range to avoid duplicate rows. Clients can force creation with force_create=1.
$force_create = isset($_POST['force_create']) && (strval($_POST['force_create']) === '1' || strtolower(strval($_POST['force_create'])) === 'true');
if (empty($assessment_id) && !$force_create) {
        $reuseStmt = $conn->prepare("SELECT id FROM patient_bp_assessments WHERE patient_id = ? AND status = 'pending' AND bp_range = ? ORDER BY updated_at DESC LIMIT 1");
        if ($reuseStmt) {
                $reuseStmt->bind_param('is', $patient_id, $bp_range);
                $reuseStmt->execute();
                $rres = $reuseStmt->get_result();
                $existing = $rres->fetch_assoc();
                if ($existing && isset($existing['id'])) {
                        $assessment_id = (int)$existing['id'];
                }
        }
}

// If assessment_id provided -> update existing assessment (patient can update own assessment)
if ($assessment_id && $assessment_id > 0) {
        // verify assessment exists and belongs to this patient
        $check = $conn->prepare("SELECT patient_id FROM patient_bp_assessments WHERE id = ? LIMIT 1");
        $check->bind_param('i', $assessment_id);
        $check->execute();
        $res = $check->get_result();
        $row = $res->fetch_assoc();
        if (!$row) { http_response_code(404); echo json_encode(['error'=>'assessment_not_found']); exit; }
        if ((int)$row['patient_id'] !== $patient_id) { http_response_code(403); echo json_encode(['error'=>'not_owner']); exit; }

        $sql = "UPDATE patient_bp_assessments SET bp_range = ?, headache = ?, swelling = ?, vision_issues = ?, systolic = ?, diastolic = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) { http_response_code(500); echo json_encode(['error'=>'db_prepare_failed','message'=>$conn->error]); exit; }
        $stmt->bind_param('siiissi', $bp_range, $headache, $swelling, $vision_issues, $systolic, $diastolic, $assessment_id);
        $ok = $stmt->execute();
        if (!$ok) { http_response_code(500); echo json_encode(['error'=>'db_execute_failed','message'=>$stmt->error]); exit; }

        echo json_encode(['success'=>true,'assessment_id'=>$assessment_id,'updated'=>true]);

} else {
        // Insert new assessment
        $sql = "INSERT INTO patient_bp_assessments (patient_id, bp_range, headache, swelling, vision_issues, systolic, diastolic)
                        VALUES (?,?,?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) { http_response_code(500); echo json_encode(['error'=>'db_prepare_failed','message'=>$conn->error]); exit; }
        $stmt->bind_param('isiiiis', $patient_id, $bp_range, $headache, $swelling, $vision_issues, $systolic, $diastolic);
        $ok = $stmt->execute();
        if (!$ok) { http_response_code(500); echo json_encode(['error'=>'db_execute_failed','message'=>$stmt->error]); exit; }

        $id = $conn->insert_id;
        echo json_encode(['success'=>true,'assessment_id'=>$id,'created'=>true]);
}

// Example curl (form-data):
// curl -X POST -F "patient_id=7" -F "bp_range=140–159 / 90–99 (Stage 1)" -F "headache=1" -F "swelling=0" -F "vision_issues=0" -F "systolic=140" -F "diastolic=90" http://localhost/pregcare/save_bp_assessment.php

?>
