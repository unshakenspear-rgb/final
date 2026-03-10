<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
$conn = db_connect();
$upcoming = $conn->query("SELECT * FROM events WHERE start_datetime >= NOW() ORDER BY start_datetime ASC LIMIT 10");
$lessons = $conn->query("SELECT * FROM lessons ORDER BY published_date DESC LIMIT 5");
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'portal_header.php'; ?>
  <section class="grid cols-3">
    <div class="card" style="grid-column: span 2;">
      <h3>Upcoming Events</h3>
      <table>
        <thead><tr><th>When</th><th>Title</th><th>Location</th></tr></thead>
        <tbody>
          <?php while ($r = $upcoming->fetch_assoc()): ?>
            <tr>
              <td class="muted"><?php echo e((new DateTime($r['start_datetime']))->format('M d, Y h:i a')); ?></td>
              <td><?php echo e($r['title']); ?></td>
              <td><?php echo e($r['location'] ?: '—'); ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
      <a class="btn" href="<?php echo e(APP_BASE_URL); ?>/portal/events.php">Open Calendar</a>
    </div>
    <div class="card">
      <h3>Weekly Lessons</h3>
      <ul style="list-style:none;padding:0;margin:0">
        <?php while ($l = $lessons->fetch_assoc()): ?>
          <li style="margin:.35rem 0">
            <div><strong><?php echo e($l['title']); ?></strong></div>
            <div class="muted"><?php echo e($l['type']); ?> • <?php echo e($l['published_date']); ?></div>
            <div><a class="btn secondary" href="<?php echo e(APP_BASE_URL . '/../storage/' . $l['file_path']); ?>" target="_blank">Open</a></div>
          </li>
        <?php endwhile; ?>
      </ul>
      <a class="btn" href="<?php echo e(APP_BASE_URL); ?>/portal/lessons.php">All Lessons</a>
    </div>
  </section>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'portal_footer.php'; ?>

