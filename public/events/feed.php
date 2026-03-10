<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
$conn = db_connect();
$start = $_GET['start'] ?? null;
$end = $_GET['end'] ?? null;
if (!$start || !$end) { http_response_code(400); echo 'missing range'; exit; }
$stmt = db_prepare($conn, "SELECT id, title, start_datetime, end_datetime, location FROM events WHERE start_datetime BETWEEN ? AND ? ORDER BY start_datetime ASC");
$stmt->bind_param('ss', $start, $end);
$stmt->execute();
$res = $stmt->get_result();
$events = [];
while ($e = $res->fetch_assoc()) {
  $events[] = [
    'id' => (int)$e['id'],
    'title' => $e['title'],
    'start' => (new DateTime($e['start_datetime']))->format(DateTime::ATOM),
    'end' => $e['end_datetime'] ? (new DateTime($e['end_datetime']))->format(DateTime::ATOM) : null,
    'extendedProps' => ['location' => $e['location']],
  ];
}
header('Content-Type: application/json');
echo json_encode($events);

