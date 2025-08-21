<?php
// api/save_participant.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Jangan tampilkan warning ke output HTML (biar JSON bersih)
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok'=>false, 'error'=>'METHOD_NOT_ALLOWED']);
  exit;
}

require_once __DIR__ . '/../config/db.php'; // file ini hanya membuat $pdo (PDO)

try {
  $raw = file_get_contents('php://input') ?: '';
  $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok'=>false, 'error'=>'INVALID_JSON', 'detail'=>$e->getMessage()]);
  exit;
}

$name        = isset($data['name']) ? trim((string)$data['name']) : '';
$institution = isset($data['institution']) ? trim((string)$data['institution']) : '';
$period      = isset($data['period']) ? trim((string)$data['period']) : '';
$competency  = isset($data['competency']) ? trim((string)$data['competency']) : '';
$ip          = $_SERVER['REMOTE_ADDR'] ?? null;

if ($name==='' || $institution==='' || $period==='' || $competency==='') {
  http_response_code(422);
  echo json_encode(['ok'=>false, 'error'=>'EMPTY_FIELD']);
  exit;
}

try {
  $stmt = $pdo->prepare("
    INSERT INTO participants (name, institution, period, competency, ip_address)
    VALUES (?, ?, ?, ?, ?)
  ");
  $stmt->execute([$name, $institution, $period, $competency, $ip]);

  echo json_encode([
    'ok' => true,
    'id' => (int)$pdo->lastInsertId(),
    'message' => 'Participant saved'
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false, 'error'=>'DB_INSERT_FAILED', 'detail'=>$e->getMessage()]);
}
