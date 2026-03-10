<?php
declare(strict_types=1);
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
$conn = db_connect();

// Quick stats
$stats = [
  'members' => 0,
  'attendance_today' => 0,
  'contributions_month' => 0.0
];

$res = $conn->query("SELECT COUNT(*) as c FROM members");
if ($res) { $stats['members'] = (int)$res->fetch_assoc()['c']; }

$today = (new DateTime('now'))->format('Y-m-d');
$stmt = db_prepare($conn, "SELECT COUNT(*) as c FROM attendance WHERE event_date = ?");
$stmt->bind_param('s', $today);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
$stats['attendance_today'] = (int)($r['c'] ?? 0);

$monthStart = (new DateTime('first day of this month'))->format('Y-m-d');
$stmt = db_prepare($conn, "SELECT COALESCE(SUM(amount),0) as s FROM contributions WHERE date >= ?");
$stmt->bind_param('s', $monthStart);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
$stats['contributions_month'] = (float)$r['s'];

// Latest lesson
$lesson = null;
$rs = $conn->query("SELECT * FROM lessons WHERE type='lesson' ORDER BY published_date DESC, id DESC LIMIT 1");
if ($rs && $rs->num_rows) { $lesson = $rs->fetch_assoc(); }
$lessonLabel = 'Current Week';
if ($lesson && preg_match('/(\d{1,2})/', $lesson['title'], $m)) {
  $lessonLabel = 'Lesson ' . $m[1];
}

// Upcoming events next 7 days
$now = new DateTimeImmutable();
$end = $now->modify('+7 days');
$stmt = db_prepare($conn, "SELECT * FROM events WHERE start_datetime BETWEEN ? AND ? ORDER BY start_datetime ASC LIMIT 10");
$s1 = $now->format('Y-m-d H:i:s');
$s2 = $end->format('Y-m-d H:i:s');
$stmt->bind_param('ss', $s1, $s2);
$stmt->execute();
$upcoming = $stmt->get_result();

// Simple daily devotional (fallback if no 'devotional' upload)
$verses = [
  ["Be still, and know that I am God.", "Psalm 46:10"],
  ["The Lord is my shepherd; I shall not want.", "Psalm 23:1"],
  ["Trust in the Lord with all your heart.", "Proverbs 3:5"],
  ["Your word is a lamp to my feet.", "Psalm 119:105"],
  ["Cast all your anxiety on Him because He cares for you.", "1 Peter 5:7"],
  ["I can do all things through Christ.", "Philippians 4:13"],
  ["The Lord is near to all who call on Him.", "Psalm 145:18"],
];
$idx = ((int)date('z')) % count($verses);
$verse = $verses[$idx];
?>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
  <div style="margin-bottom:1rem">
    <h2 style="margin:.2rem 0">Good <?php echo (int)date('H')<12?'Morning':((int)date('H')<18?'Afternoon':'Evening'); ?></h2>
    <div class="muted"><?php echo (new DateTime())->format('l, F j, Y'); ?></div>
  </div>

  <section class="grid cols-3">
    <div class="card" style="grid-column: span 2;">
      <div class="muted" style="font-weight:700;letter-spacing:.04em;margin-bottom:.3rem">TODAY’S DEVOTIONAL</div>
      <div style="font-size:1.2rem;margin:.2rem 0  .4rem">“<?php echo e($verse[0]); ?>”</div>
      <div class="muted">— <?php echo e($verse[1]); ?></div>
    </div>
    <div class="card">
      <div class="muted" style="font-weight:700;letter-spacing:.04em;margin-bottom:.3rem">AT A GLANCE</div>
      <div class="stats">
        <div class="stat">
          <div class="stat-value"><?php echo $stats['members']; ?></div>
          <div class="stat-label">Total Members</div>
        </div>
        <div class="stat">
          <div class="stat-value"><?php echo e($lesson ? $lessonLabel : '—'); ?></div>
          <div class="stat-label">Current Week</div>
        </div>
      </div>
    </div>
  </section>

  <section class="grid cols-3" style="margin-top:1rem">
    <div class="card">
      <div class="muted" style="font-weight:700;letter-spacing:.04em;margin-bottom:.3rem">THIS WEEK’S LESSON</div>
      <?php if ($lesson): ?>
        <div style="font-weight:700"><?php echo e($lesson['title']); ?></div>
        <div class="muted" style="margin:.4rem 0"><?php echo e($lesson['published_date']); ?></div>
        <a class="btn secondary" target="_blank" href="<?php echo e(APP_BASE_URL . '/../storage/' . $lesson['file_path']); ?>">Read this week’s lesson →</a>
      <?php else: ?>
        <div class="muted">No lesson uploaded yet.</div>
      <?php endif; ?>
    </div>
    <div class="card" style="grid-column: span 2;">
      <div style="display:flex;justify-content:space-between;align-items:center">
        <div class="muted" style="font-weight:700;letter-spacing:.04em;margin-bottom:.3rem">UPCOMING EVENTS — NEXT 7 DAYS</div>
        <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/events/list.php">Open Events</a>
      </div>
      <table>
        <thead><tr><th>When</th><th>Title</th><th>Location</th><th></th></tr></thead>
        <tbody>
          <?php if ($upcoming && $upcoming->num_rows): while ($e = $upcoming->fetch_assoc()): ?>
            <tr>
              <td class="muted"><?php echo e((new DateTime($e['start_datetime']))->format('M d, D · g:i A')); ?></td>
              <td><?php echo e($e['title']); ?></td>
              <td class="muted"><?php echo e($e['location'] ?: '—'); ?></td>
              <td style="text-align:right">
                <a class="btn" href="<?php echo e(APP_BASE_URL); ?>/events/list.php?view=calendar">View</a>
              </td>
            </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="4" class="muted">No upcoming events within 7 days.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
