<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php'; // provides $conn (mysqli)

$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : null;
$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : null;

if (!$assessment_id && !$patient_id) { http_response_code(400); echo json_encode(['error'=>'assessment_id or patient_id required']); exit; }

try {
    if ($assessment_id) {
        $sql = "SELECT a.*, u.full_name AS patient_name, u.email AS patient_email
                FROM patient_anemia_assessments a
                LEFT JOIN users u ON u.id = a.patient_id
                WHERE a.id = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $assessment_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
    } else {
        $sql = "SELECT a.*, u.full_name AS patient_name FROM patient_anemia_assessments a
                LEFT JOIN users u ON u.id = a.patient_id
                WHERE a.patient_id = ?
                ORDER BY a.created_at DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $patient_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
    }

    if (!$row) { http_response_code(404); echo json_encode(['error'=>'not_found']); exit; }

    $response = [
        'assessment_id' => (int)$row['id'],
        'patient_id' => (int)$row['patient_id'],
        'patient_name' => $row['patient_name'],
        'hbLevel' => $row['hb_level'],
        'bloodTransfusion' => (bool)$row['blood_transfusion'],
        'bleedingDisorder' => (bool)$row['bleeding_disorder'],
        'mcv' => $row['mcv'],
        'mch' => $row['mch'],
        'mchc' => $row['mchc'],
        'rdw' => $row['rdw'],
        'mentzerLevel' => $row['mentzer_level'],
        'ironDeficiency' => is_null($row['iron_deficiency']) ? null : (bool)$row['iron_deficiency'],
        'ironResult' => $row['iron_result'],
        'doctorNote' => $row['doctor_note'],
        'status' => $row['status'],
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at']
    ];

    echo json_encode(['success'=>true,'data'=>$response]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>'server_error','message'=>$e->getMessage()]);
}

// Example usage:
// GET get_anemia_assessment.php?assessment_id=123
// GET get_anemia_assessment.php?patient_id=7

?>
