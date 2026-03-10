<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
$conn = db_connect();
$type = $_GET['type'] ?? '';
if ($type && in_array($type, ['lesson','gaceta','devotional'], true)) {
  $stmt = $conn->prepare("SELECT * FROM lessons WHERE type=? ORDER BY published_date DESC, id DESC");
  $stmt->bind_param('s', $type);
  $stmt->execute();
  $rows = $stmt->get_result();
} else {
  $rows = $conn->query("SELECT * FROM lessons ORDER BY published_date DESC, id DESC");
}
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'portal_header.php'; ?>
  <div class="card">
    <h3>Weekly Lessons</h3>
    <form method="get" class="form-row">
      <div>
        <label>Type</label>
        <select name="type" onchange="this.form.submit()">
          <option value="">All</option>
          <option value="lesson" <?php echo $type==='lesson'?'selected':''; ?>>Sabbath School Lesson</option>
          <option value="gaceta" <?php echo $type==='gaceta'?'selected':''; ?>>Gaceta</option>
          <option value="devotional" <?php echo $type==='devotional'?'selected':''; ?>>Devotional</option>
        </select>
      </div>
    </form>
    <table>
      <thead><tr><th>Date</th><th>Title</th><th>Type</th><th></th></tr></thead>
      <tbody>
        <?php while ($r = $rows->fetch_assoc()): ?>
          <tr>
            <td><?php echo e($r['published_date']); ?></td>
            <td><?php echo e($r['title']); ?></td>
            <td class="muted"><?php echo e($r['type']); ?></td>
            <td><a class="btn" href="<?php echo e(APP_BASE_URL . '/../storage/' . $r['file_path']); ?>" target="_blank">Open</a></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'portal_footer.php'; ?>

