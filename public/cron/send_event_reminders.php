<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'sms.php';
$conn = db_connect();
$conn->query("CREATE TABLE IF NOT EXISTS event_notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  member_id INT NOT NULL,
  type ENUM('announcement','reminder') NOT NULL,
  sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_event_member_type (event_id, member_id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$hoursAhead = isset($_GET['hours']) ? max(1, min(72, (int)$_GET['hours'])) : 24;
$now = new DateTimeImmutable();
$end = $now->modify("+{$hoursAhead} hours");
$startStr = $now->format('Y-m-d H:i:s');
$endStr = $end->format('Y-m-d H:i:s');

$stmt = $conn->prepare("SELECT * FROM events WHERE start_datetime BETWEEN ? AND ? ORDER BY start_datetime ASC");
$stmt->bind_param('ss', $startStr, $endStr);
$stmt->execute();
$events = $stmt->get_result();

$sent = 0; $skipped = 0;
while ($ev = $events->fetch_assoc()) {
  $eventId = (int)$ev['id'];
  $when = (new DateTime($ev['start_datetime']))->format('M d, Y h:i a');
  $msg = "Reminder: {$ev['title']} on {$when}" . ($ev['location'] ? " at {$ev['location']}" : "");
  $members = $conn->query("SELECT id, phone FROM members WHERE status='active' AND phone IS NOT NULL AND phone <> ''");
  while ($m = $members->fetch_assoc()) {
    $mid = (int)$m['id'];
    $already = $conn->query("SELECT 1 FROM event_notifications WHERE event_id={$eventId} AND member_id={$mid} AND type='reminder' LIMIT 1");
    if ($already && $already->num_rows) { $skipped++; continue; }
    $err = null;
    if (sms_send($m['phone'], $msg, $err)) {
      $conn->query("INSERT INTO event_notifications (event_id, member_id, type) VALUES ({$eventId}, {$mid}, 'reminder')");
      $sent++;
    }
  }
}
header('Content-Type: application/json');
echo json_encode(['sent' => $sent, 'skipped' => $skipped, 'hours_ahead' => $hoursAhead]);

