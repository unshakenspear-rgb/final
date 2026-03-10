<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();
$conn->query("CREATE TABLE IF NOT EXISTS lessons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  type ENUM('lesson','gaceta','devotional') NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  published_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $title = trim($_POST['title'] ?? '');
    $type = $_POST['type'] ?? 'lesson';
    $date = $_POST['published_date'] ?: (new DateTime())->format('Y-m-d');
    if ($title && isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $base = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($title));
        $fname = $base . '-' . time() . '.' . $ext;
        $dest = LESSONS_PATH . DIRECTORY_SEPARATOR . $fname;
        if (move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
            $rel = 'lessons/' . $fname;
            $stmt = db_prepare($conn, "INSERT INTO lessons (title, type, file_path, published_date) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $title, $type, $rel, $date);
            $stmt->execute();
            $msg = 'Uploaded.';
        } else {
            $msg = 'Upload failed.';
        }
    } else {
        $msg = 'Title and file are required.';
    }
}

$typeFilter = $_GET['type'] ?? '';
$sql = "SELECT * FROM lessons";
if ($typeFilter && in_array($typeFilter, ['lesson','gaceta','devotional'], true)) {
    $stmt = db_prepare($conn, $sql . " WHERE type=? ORDER BY published_date DESC");
    $stmt->bind_param('s', $typeFilter);
    $stmt->execute();
    $rows = $stmt->get_result();
} else {
    $rows = $conn->query($sql . " ORDER BY published_date DESC");
}
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
  <div class="card">
    <h3>Weekly Lessons</h3>
    <?php if ($msg): ?><div class="notice"><?php echo e($msg); ?></div><?php endif; ?>
    <div class="grid cols-3" style="margin-top:1rem">
      <div>
        <h4>Upload</h4>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div><label>Title</label><input name="title" required></div>
          <div class="form-row">
            <div>
              <label>Type</label>
              <select name="type">
                <option value="lesson">Sabbath School Lesson</option>
                <option value="gaceta">Gaceta</option>
                <option value="devotional">Devotional</option>
              </select>
            </div>
            <div>
              <label>Published Date</label>
              <input type="date" name="published_date" value="<?php echo (new DateTime())->format('Y-m-d'); ?>">
            </div>
          </div>
          <div><label>File (PDF or Media)</label><input type="file" name="file" required></div>
          <button class="btn ok" name="upload" value="1">Upload</button>
        </form>
      </div>
      <div style="grid-column: span 2;">
        <h4>Library</h4>
        <form method="get" class="form-row">
          <div>
            <label>Filter by Type</label>
            <select name="type" onchange="this.form.submit()">
              <option value="">All</option>
              <option value="lesson" <?php echo $typeFilter==='lesson'?'selected':''; ?>>Lesson</option>
              <option value="gaceta" <?php echo $typeFilter==='gaceta'?'selected':''; ?>>Gaceta</option>
              <option value="devotional" <?php echo $typeFilter==='devotional'?'selected':''; ?>>Devotional</option>
            </select>
          </div>
        </form>
        <table>
          <thead><tr><th>Date</th><th>Title</th><th>Type</th><th>File</th></tr></thead>
          <tbody>
            <?php while ($r = $rows->fetch_assoc()): ?>
              <tr>
                <td><?php echo e($r['published_date']); ?></td>
                <td><?php echo e($r['title']); ?></td>
                <td><?php echo e($r['type']); ?></td>
                <td><a class="btn" href="<?php echo e(APP_BASE_URL . '/../storage/' . $r['file_path']); ?>" target="_blank">Open</a></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>

