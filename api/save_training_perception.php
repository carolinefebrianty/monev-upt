<?php
// api/save_training_perception.php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok'=>false,'error'=>'METHOD_NOT_ALLOWED']);
  exit;
}

require_once __DIR__ . '/../config/db.php';

/*
Body JSON yang diharapkan:
{
  "participant_id": 123,
  "answers": {"q1":1,...,"q10":5},
  "training_comments": "..."
}
*/
$raw = file_get_contents('php://input');
$body = json_decode($raw, true);

$pid = isset($body['participant_id']) ? (int)$body['participant_id'] : 0;
$answers = $body['answers'] ?? [];
$comments = isset($body['training_comments']) ? trim($body['training_comments']) : null;

if ($pid <= 0) {
  http_response_code(422);
  echo json_encode(['ok'=>false,'error'=>'INVALID_PARTICIPANT_ID']);
  exit;
}

// Pastikan peserta ada
$check = $pdo->prepare("SELECT id FROM participants WHERE id = ?");
$check->execute([$pid]);
if (!$check->fetch()) {
  http_response_code(404);
  echo json_encode(['ok'=>false,'error'=>'PARTICIPANT_NOT_FOUND']);
  exit;
}

// Validasi 10 pertanyaan skala 1-5
$qs = ['q1','q2','q3','q4','q5','q6','q7','q8','q9','q10'];
foreach ($qs as $q) {
  if (!isset($answers[$q])) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>'MISSING_ANSWER','field'=>$q]);
    exit;
  }
  $val = (int)$answers[$q];
  if ($val < 1 || $val > 5) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>'INVALID_SCALE','field'=>$q]);
    exit;
  }
}

// Simpan
try {
  $stmt = $pdo->prepare("
    INSERT INTO training_perceptions
      (participant_id, q1,q2,q3,q4,q5,q6,q7,q8,q9,q10, training_comments)
    VALUES
      (?,?,?,?,?,?,?,?,?,?,?,?)
  ");
  $stmt->execute([
    $pid,
    (int)$answers['q1'],
    (int)$answers['q2'],
    (int)$answers['q3'],
    (int)$answers['q4'],
    (int)$answers['q5'],
    (int)$answers['q6'],
    (int)$answers['q7'],
    (int)$answers['q8'],
    (int)$answers['q9'],
    (int)$answers['q10'],
    $comments ?: null
  ]);

  echo json_encode([
    'ok' => true,
    'perception_id' => $pdo->lastInsertId(),
    'message' => 'Training perception saved'
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'DB_INSERT_FAILED','detail'=>$e->getMessage()]);
}
