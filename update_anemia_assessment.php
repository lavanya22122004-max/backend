<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php'; // provides $conn (mysqli)

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['assessment_id']) || empty($input['doctor_id'])) { http_response_code(400); echo json_encode(['error'=>'assessment_id and doctor_id required']); exit; }

try {
    $allowed = ['mentzer_level','iron_deficiency','iron_result','doctor_note','status'];
    $setParts = [];
    $types = '';
    $values = [];

    foreach ($allowed as $f) {
        if (isset($input[$f])) {
            $setParts[] = "$f = ?";
            $values[] = $input[$f];
            // build types
            if (in_array($f, ['iron_deficiency'])) { $types .= 'i'; }
            else { $types .= 's'; }
        }
    }

    // always set doctor_id and reviewed_at
    $setParts[] = "doctor_id = ?";
    $values[] = (int)$input['doctor_id'];
    $types .= 'i';

    $setParts[] = "reviewed_at = NOW()";

    if (empty($setParts)) { http_response_code(400); echo json_encode(['error'=>'no_fields']); exit; }

    $sql = "UPDATE patient_anemia_assessments SET " . implode(', ', $setParts) . " WHERE id = ?";
    $values[] = (int)$input['assessment_id'];
    $types .= 'i';

    $stmt = $conn->prepare($sql);
    if (!$stmt) { http_response_code(500); echo json_encode(['error'=>'db_prepare_failed','message'=>$conn->error]); exit; }

    // bind params dynamically
    $bind_names[] = $types;
    for ($i=0; $i<count($values); $i++) { $bind_name = 'bind' . $i; $$bind_name = $values[$i]; $bind_names[] = &$$bind_name; }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
    $ok = $stmt->execute();
    if (!$ok) { http_response_code(500); echo json_encode(['error'=>'db_execute_failed','message'=>$stmt->error]); exit; }

    // append review entry into `review_history` JSON column (single-table approach)
    $changes = [];
    foreach ($allowed as $f) { if (isset($input[$f])) $changes[$f] = $input[$f]; }
    if (!empty($changes)) {
        $entry = [
            'changed_by' => (int)$input['doctor_id'],
            'role' => 'doctor',
            'changes' => $changes,
            'created_at' => date('c')
        ];

        $entry_json = json_encode($entry);
        $audit_sql = "UPDATE patient_anemia_assessments
                      SET review_history = JSON_ARRAY_APPEND(IFNULL(review_history, JSON_ARRAY()), '$', CAST(? AS JSON))
                      WHERE id = ?";
        $audit_stmt = $conn->prepare($audit_sql);
        if ($audit_stmt) {
            $aid = (int)$input['assessment_id'];
            $audit_stmt->bind_param('si', $entry_json, $aid);
            $audit_stmt->execute();
        }
    }

    echo json_encode(['success'=>true,'assessment_id'=>$input['assessment_id']]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>'server_error','message'=>$e->getMessage()]);
}

// Example request JSON:
// {
//   "assessment_id":123,
//   "doctor_id":1,
//   "mentzer_level":"Less than 13",
//   "iron_deficiency":1,
//   "iron_result":"Likely Iron Deficiency Anemia",
//   "doctor_note":"Follow up in 2 weeks",
//   "status":"reviewed"
// }

?>
