<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();
$id = (int)($_POST['id'] ?? 0);
$start = $_POST['start_iso'] ?? '';
$end = $_POST['end_iso'] ?? '';
if (!$id || !$start) { http_response_code(400); echo 'bad request'; exit; }
$startDt = (new DateTime($start))->format('Y-m-d H:i:s');
$endDt = $end ? (new DateTime($end))->format('Y-m-d H:i:s') : null;
if ($endDt) {
  $stmt = db_prepare($conn, "UPDATE events SET start_datetime=?, end_datetime=? WHERE id=?");
  $stmt->bind_param('ssi', $startDt, $endDt, $id);
} else {
  $stmt = db_prepare($conn, "UPDATE events SET start_datetime=?, end_datetime=NULL WHERE id=?");
  $stmt->bind_param('si', $startDt, $id);
}
$ok = $stmt->execute();
if (!$ok) { http_response_code(500); echo 'error'; exit; }
http_response_code(204);

