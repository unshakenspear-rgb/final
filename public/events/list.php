<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'sms.php';
require_login();
verify_csrf();
$conn = db_connect();
$conn->query("CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  description TEXT NULL,
  start_datetime DATETIME NOT NULL,
  end_datetime DATETIME NULL,
  location VARCHAR(120) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$view = $_GET['view'] ?? 'list';

// Month context for list view and redirects
$month = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('n');
$year = isset($_GET['year']) ? max(1970, min(2099, (int)$_GET['year'])) : (int)date('Y');
$firstDay = (new DateTime(sprintf('%04d-%02d-01', $year, $month)));
$startRange = $firstDay->format('Y-m-d') . ' 00:00:00';
$lastDay = (clone $firstDay)->modify('last day of this month');
$endRange = $lastDay->format('Y-m-d') . ' 23:59:59';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $start = $_POST['start_datetime'] ?? '';
    $end = $_POST['end_datetime'] ?: null;
    $loc = trim($_POST['location'] ?? '');
    if ($title && $start) {
        $stmt = db_prepare($conn, "INSERT INTO events (title, description, start_datetime, end_datetime, location) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $title, $desc, $start, $end, $loc);
        if ($stmt->execute()) {
            if (!empty($_POST['notify_sms'])) {
                $conn->query("CREATE TABLE IF NOT EXISTS event_notifications (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  event_id INT NOT NULL,
                  member_id INT NOT NULL,
                  type ENUM('announcement','reminder') NOT NULL,
                  sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  UNIQUE KEY uniq_event_member_type (event_id, member_id, type)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                $eventId = $conn->insert_id;
                $when = (new DateTime($start))->format('M d, Y h:i a');
                $msg = "New Event: {$title} on {$when}" . ($loc ? " at {$loc}" : "");
                $members = $conn->query("SELECT id, phone FROM members WHERE status='active' AND phone IS NOT NULL AND phone <> ''");
                while ($m = $members->fetch_assoc()) {
                    $mid = (int)$m['id'];
                    $already = $conn->query("SELECT 1 FROM event_notifications WHERE event_id={$eventId} AND member_id={$mid} AND type='announcement' LIMIT 1");
                    if ($already && $already->num_rows) continue;
                    $err = null;
                    if (sms_send($m['phone'], $msg, $err)) {
                        $conn->query("INSERT INTO event_notifications (event_id, member_id, type) VALUES ({$eventId}, {$mid}, 'announcement')");
                    }
                }
            }
            $dt = new DateTime($start);
            $m = (int)$dt->format('n');
            $y = (int)$dt->format('Y');
            header('Location: ' . APP_BASE_URL . '/events/list.php?month=' . $m . '&year=' . $y);
            exit;
        }
    }
}
if (isset($_POST['delete']) && is_admin()) {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = db_prepare($conn, "DELETE FROM events WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

$rows = $conn->query("SELECT * FROM events ORDER BY start_datetime DESC");
// List view data for current month
$stmtList = db_prepare($conn, "SELECT * FROM events WHERE start_datetime BETWEEN ? AND ? ORDER BY start_datetime ASC");
$stmtList->bind_param('ss', $startRange, $endRange);
$stmtList->execute();
$listRows = $stmtList->get_result();
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
  <div class="card">
    <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
      <div>
        <h3 style="margin:.2rem 0">Events</h3>
        <div class="muted">Church activities, programs, and announcements</div>
      </div>
      <div class="form-row" style="align-items:center;justify-content:flex-end">
        <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/events/list.php?view=<?php echo $view==='calendar'?'list':'calendar'; ?>&month=<?php echo $month; ?>&year=<?php echo $year; ?>">
          <?php echo $view==='calendar' ? 'List View' : 'Calendar View'; ?>
        </a>
        <a class="btn ok" href="#add-event">Add Event</a>
      </div>
    </div>
    <?php if ($view === 'calendar'): ?>
      <div id="calendar" style="background:#fff1;border:1px solid #fff2;border-radius:.5rem;padding:.5rem"></div>
    <?php else: ?>
      <div class="form-row" style="justify-content: space-between;align-items:center;margin:.5rem 0 1rem">
        <div>
          <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/events/list.php?month=<?php echo $month===1?12:$month-1; ?>&year=<?php echo $month===1?$year-1:$year; ?>">Prev</a>
          <strong style="margin:0 1rem"><?php echo e(date('F Y', $firstDay->getTimestamp())); ?></strong>
          <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/events/list.php?month=<?php echo $month===12?1:$month+1; ?>&year=<?php echo $month===12?$year+1:$year; ?>">Next</a>
        </div>
        <form method="get" class="form-row" style="align-items:center">
          <input type="hidden" name="view" value="list">
          <div><label>Month</label><input type="number" name="month" min="1" max="12" value="<?php echo $month; ?>"></div>
          <div><label>Year</label><input type="number" name="year" min="1970" max="2099" value="<?php echo $year; ?>"></div>
          <div style="align-self:end"><button class="btn">Go</button></div>
        </form>
      </div>
      <div class="event-list">
        <?php
        $currentMonthLabel = strtoupper(date('F Y', $firstDay->getTimestamp()));
        echo '<div class="muted" style="margin:.5rem 0 1rem;letter-spacing:.05em">'.$currentMonthLabel.'</div>';
        while ($e = $listRows->fetch_assoc()):
          $d = new DateTime($e['start_datetime']);
          $dow = strtoupper($d->format('D'));
          $day = $d->format('j');
          $timeRange = $d->format('g:i A');
          if ($e['end_datetime']) {
            $timeRange .= ' – ' . (new DateTime($e['end_datetime']))->format('g:i A');
          }
        ?>
          <div class="event-row" style="display:flex;gap:1rem;align-items:stretch;margin:.6rem 0;padding:.75rem 1rem;border:1px solid var(--border);border-radius:.75rem;background:var(--surface)">
            <div class="date-badge" style="min-width:72px;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#fafafa;border:1px solid var(--border);border-radius:.6rem">
              <div class="muted" style="font-size:.8rem;font-weight:700"><?php echo e($dow); ?></div>
              <div style="font-size:1.6rem;font-weight:800;line-height:1"><?php echo e($day); ?></div>
            </div>
            <div style="flex:1">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap">
                <div>
                  <div style="font-weight:700"><?php echo e($e['title']); ?></div>
                  <div class="muted" style="font-size:.9rem"><?php echo e($timeRange); ?><?php echo $e['location'] ? ' • '.e($e['location']) : ''; ?></div>
                </div>
                <?php if (is_admin()): ?>
                  <form method="post" onsubmit="return confirm('Delete event?')" style="margin-left:auto">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                    <button class="btn danger" name="delete" value="1">Delete</button>
                  </form>
                <?php endif; ?>
              </div>
              <?php if (!empty($e['description'])): ?>
                <div class="muted" style="margin-top:.4rem"><?php echo nl2br(e($e['description'])); ?></div>
              <?php endif; ?>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    <?php endif; ?>
    <div class="grid cols-3">
      <div>
        <h4>Create Event</h4>
      <h4 id="add-event">Create Event</h4>
      <form method="post">
          <div><label>Title</label><input name="title" required></div>
          <div><label>Description</label><textarea name="description" rows="3"></textarea></div>
          <div class="form-row">
            <div><label>Start</label><input type="datetime-local" name="start_datetime" required></div>
            <div><label>End</label><input type="datetime-local" name="end_datetime"></div>
            <div><label>End</label><input type="datetime-local" name="end_datetime"></div>
          </div>
          <div><label>Location</label><input name="location"></div>
        <div style="margin:.4rem 0">
          <label><input type="checkbox" name="notify_sms" value="1"> Notify members by SMS</label>
          <div class="muted">Sends an SMS to active members using their phone number on file.</div>
        </div>
          <button class="btn ok" name="add" value="1">Add</button>
        </form>
      </div>
      <div style="grid-column: span 2;">
        <h4>Upcoming</h4>
        <table>
          <thead><tr><th>When</th><th>Title</th><th>Location</th><th></th></tr></thead>
          <tbody>
            <?php while ($r = $rows->fetch_assoc()): ?>
              <tr>
                <td>
                  <?php echo e((new DateTime($r['start_datetime']))->format('M d, Y h:i a')); ?>
                  <?php if ($r['end_datetime']): ?>
                    – <?php echo e((new DateTime($r['end_datetime']))->format('M d, Y h:i a')); ?>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?php echo e($r['title']); ?></strong><br>
                  <span class="muted"><?php echo nl2br(e($r['description'] ?? '')); ?></span>
                </td>
                <td><?php echo e($r['location'] ?: '—'); ?></td>
                <td style="text-align:right">
                  <?php if (is_admin()): ?>
                    <form method="post" onsubmit="return confirm('Delete event?')">
                      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                      <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                      <button class="btn danger" name="delete" value="1">Delete</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php if ($view === 'calendar'): ?>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const el = document.getElementById('calendar');
        if (!el) return;
        const calendar = new FullCalendar.Calendar(el, {
          initialView: 'dayGridMonth',
          headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
          events: { url: '<?php echo e(APP_BASE_URL); ?>/events/feed.php' },
          editable: true,
          eventDrop: async function(info) {
            const fd = new FormData();
            fd.append('csrf_token', '<?php echo e(csrf_token()); ?>');
            fd.append('id', info.event.id);
            fd.append('start_iso', info.event.start.toISOString());
            fd.append('end_iso', info.event.end ? info.event.end.toISOString() : '');
            const res = await fetch('<?php echo e(APP_BASE_URL); ?>/events/update_datetime.php', { method: 'POST', body: fd });
            if (!res.ok) { info.revert(); alert('Failed to update date/time'); }
          },
          eventResize: async function(info) {
            const fd = new FormData();
            fd.append('csrf_token', '<?php echo e(csrf_token()); ?>');
            fd.append('id', info.event.id);
            fd.append('start_iso', info.event.start.toISOString());
            fd.append('end_iso', info.event.end ? info.event.end.toISOString() : '');
            const res = await fetch('<?php echo e(APP_BASE_URL); ?>/events/update_datetime.php', { method: 'POST', body: fd });
            if (!res.ok) { info.revert(); alert('Failed to update end time'); }
          }
        });
        calendar.render();
      });
    </script>
  <?php endif; ?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
