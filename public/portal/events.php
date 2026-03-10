<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
$conn = db_connect();
$month = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('n');
$year = isset($_GET['year']) ? max(1970, min(2099, (int)$_GET['year'])) : (int)date('Y');
$firstDay = (new DateTime(sprintf('%04d-%02d-01', $year, $month)));
$startRange = $firstDay->format('Y-m-d') . ' 00:00:00';
$lastDay = (clone $firstDay)->modify('last day of this month');
$endRange = $lastDay->format('Y-m-d') . ' 23:59:59';
$stmtCal = $conn->prepare("SELECT id, title, start_datetime, location FROM events WHERE start_datetime BETWEEN ? AND ? ORDER BY start_datetime ASC");
$stmtCal->bind_param('ss', $startRange, $endRange);
$stmtCal->execute();
$calRows = $stmtCal->get_result();
$eventsByDay = [];
while ($e = $calRows->fetch_assoc()) {
  $d = (new DateTime($e['start_datetime']))->format('Y-m-d');
  $eventsByDay[$d][] = $e;
}
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'portal_header.php'; ?>
  <div class="card">
    <h3>Calendar</h3>
    <div class="notice">Subscribe: <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/portal/events.ics">ICS Feed</a></div>
    <div id="calendar" style="background:#fff1;border:1px solid #fff2;border-radius:.5rem;padding:.5rem"></div>
  </div>
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const el = document.getElementById('calendar');
      const calendar = new FullCalendar.Calendar(el, {
        initialView: 'dayGridMonth',
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
        events: {
          url: '<?php echo e(APP_BASE_URL); ?>/portal/events_feed.php',
        },
        eventClick: function(info) {
          const ev = info.event;
          const startUtc = ev.start.toISOString().replace(/[-:]|\.\d{3}/g,'').replace('.000','');
          const endUtc = ev.end ? ev.end.toISOString().replace(/[-:]|\.\d{3}/g,'').replace('.000','') : startUtc;
          const loc = ev.extendedProps.location ? '&location=' + encodeURIComponent(ev.extendedProps.location) : '';
          const gurl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
            + '&text=' + encodeURIComponent(ev.title)
            + '&dates=' + encodeURIComponent(startUtc + '/' + endUtc)
            + '&details=' + encodeURIComponent('From SDA Member Portal') + loc;
          window.open(gurl, '_blank');
        }
      });
      calendar.render();
    });
  </script>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'portal_footer.php'; ?>
