<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();

$role = current_user()['role'] ?? 'viewer';
if (!in_array($role, ['admin','clerk'], true)) {
    http_response_code(403);
    echo 'forbidden';
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$newDate = $_POST['new_date'] ?? '';
if (!$id || !$newDate) {
    http_response_code(400);
    echo 'bad request';
    exit;
}

$stmt = db_prepare($conn, "SELECT start_datetime, end_datetime FROM events WHERE id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$ev = $stmt->get_result()->fetch_assoc();
if (!$ev) {
    http_response_code(404);
    echo 'not found';
    exit;
}

$start = new DateTime($ev['start_datetime']);
$end = $ev['end_datetime'] ? new DateTime($ev['end_datetime']) : null;
$timeStart = $start->format('H:i:s');
$timeEnd = $end ? $end->format('H:i:s') : null;
$newStart = $newDate . ' ' . $timeStart;
$newEnd = $timeEnd ? ($newDate . ' ' . $timeEnd) : null;

if ($newEnd) {
    $stmt = db_prepare($conn, "UPDATE events SET start_datetime=?, end_datetime=? WHERE id=?");
    $stmt->bind_param('ssi', $newStart, $newEnd, $id);
} else {
    $stmt = db_prepare($conn, "UPDATE events SET start_datetime=? WHERE id=?");
    $stmt->bind_param('si', $newStart, $id);
}
$ok = $stmt->execute();
if (!$ok) {
    http_response_code(500);
    echo 'error';
    exit;
}
echo 'ok';

