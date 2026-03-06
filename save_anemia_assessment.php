<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php'; // expects $conn (mysqli)

// Read JSON body
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { http_response_code(400); echo json_encode(['error'=>'invalid_json']); exit; }

$required = ['patient_id','hb_level'];
foreach ($required as $r) {
    if (empty($input[$r]) && $input[$r] !== '0' && $input[$r] !== 0) {
        http_response_code(400);
        echo json_encode(['error'=>"$r required"]);
        exit;
    }
}

try {
    $sql = "INSERT INTO patient_anemia_assessments
      (patient_id, hb_level, blood_transfusion, bleeding_disorder, mcv, mch, mchc, rdw)
      VALUES (?,?,?,?,?,?,?,?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) { http_response_code(500); echo json_encode(['error'=>'db_prepare_failed','message'=>$conn->error]); exit; }

    $patient_id = (int)$input['patient_id'];
    $hb_level = $input['hb_level'];
    $blood_transfusion = isset($input['blood_transfusion']) ? (int)$input['blood_transfusion'] : 0;
    $bleeding_disorder = isset($input['bleeding_disorder']) ? (int)$input['bleeding_disorder'] : 0;
    $mcv = $input['mcv'] ?? '';
    $mch = $input['mch'] ?? '';
    $mchc = $input['mchc'] ?? '';
    $rdw = $input['rdw'] ?? '';

    $stmt->bind_param('isiissss', $patient_id, $hb_level, $blood_transfusion, $bleeding_disorder, $mcv, $mch, $mchc, $rdw);
    $ok = $stmt->execute();
    if (!$ok) { http_response_code(500); echo json_encode(['error'=>'db_execute_failed','message'=>$stmt->error]); exit; }

    $id = $conn->insert_id;
    echo json_encode(['success'=>true,'assessment_id'=>$id]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>'server_error','message'=>$e->getMessage()]);
}

// Example request JSON:
// {
//   "patient_id":7,
//   "hb_level":"9 – 10.9 gm/dl",
//   "blood_transfusion":0,
//   "bleeding_disorder":0,
//   "mcv":"72",
//   "mch":"24",
//   "mchc":"30",
//   "rdw":"18"
// }

?>
