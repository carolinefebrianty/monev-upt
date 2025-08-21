<?php
// api/save_instructor_evaluation.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok'=>false,'error'=>'METHOD_NOT_ALLOWED']); exit;
}

require_once __DIR__ . '/../config/db.php';

try {
  $data = json_decode(file_get_contents('php://input') ?: '', true, 512, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'INVALID_JSON','detail'=>$e->getMessage()]); exit;
}

$pid = isset($data['participant_id']) ? (int)$data['participant_id'] : 0;
$answers = $data['answers'] ?? [];
$comments = isset($data['training_comments']) ? trim((string)$data['training_comments']) : null;

if ($pid <= 0) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'INVALID_PARTICIPANT_ID']); exit; }

$qs = ['q1','q2','q3','q4','q5','q6','q7','q8'];
foreach ($qs as $q) {
  if (!isset($answers[$q])) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'MISSING_ANSWER','field'=>$q]); exit; }
  $v = (int)$answers[$q];
  if ($v < 1 || $v > 5) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'INVALID_SCALE','field'=>$q]); exit; }
}

// pastikan participant ada
$check = $pdo->prepare("SELECT id FROM participants WHERE id=?");
$check->execute([$pid]);
if (!$check->fetch()) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'PARTICIPANT_NOT_FOUND']); exit; }

try {
  $stmt = $pdo->prepare("
    INSERT INTO instructor_evaluations
      (participant_id, q1,q2,q3,q4,q5,q6,q7,q8, training_comments)
    VALUES
      (?,?,?,?,?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE
      q1=VALUES(q1), q2=VALUES(q2), q3=VALUES(q3), q4=VALUES(q4),
      q5=VALUES(q5), q6=VALUES(q6), q7=VALUES(q7), q8=VALUES(q8),
      training_comments=VALUES(training_comments), updated_at=CURRENT_TIMESTAMP
  ");
  $stmt->execute([
    $pid,
    (int)$answers['q1'], (int)$answers['q2'], (int)$answers['q3'], (int)$answers['q4'],
    (int)$answers['q5'], (int)$answers['q6'], (int)$answers['q7'], (int)$answers['q8'],
    $comments ?: null
  ]);
  echo json_encode(['ok'=>true,'message'=>'Instructor evaluation saved']);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'DB_INSERT_FAILED','detail'=>$e->getMessage()]);
}
