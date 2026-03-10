<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();
$conn->query("CREATE TABLE IF NOT EXISTS members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  birthdate DATE NULL,
  address VARCHAR(255) NULL,
  phone VARCHAR(40) NULL,
  email VARCHAR(120) NULL,
  baptism_date DATE NULL,
  status ENUM('active','inactive','visitor') NOT NULL DEFAULT 'active',
  face_embedding JSON NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

if (isset($_POST['delete']) && is_admin()) {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = db_prepare($conn, "DELETE FROM members WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

$q = trim($_GET['q'] ?? '');
if ($q) {
    $like = '%' . $q . '%';
    $stmt = db_prepare($conn, "SELECT * FROM members WHERE first_name LIKE ? OR last_name LIKE ? ORDER BY last_name, first_name");
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $rs = $stmt->get_result();
} else {
    $rs = $conn->query("SELECT * FROM members ORDER BY last_name, first_name");
}
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
  <div class="card">
    <div class="form-row" style="justify-content: space-between; align-items: end;">
      <form method="get">
        <label>Search</label>
        <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Name">
        <button class="btn secondary" type="submit">Filter</button>
      </form>
      <div>
        <a class="btn ok" href="<?php echo e(APP_BASE_URL); ?>/members/new.php">Add Member</a>
      </div>
    </div>
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Status</th>
          <th>Phone</th>
          <th>Email</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($m = $rs->fetch_assoc()): ?>
          <tr>
            <td><?php echo e($m['last_name'] . ', ' . $m['first_name']); ?></td>
            <td><?php echo e($m['status']); ?></td>
            <td><?php echo e($m['phone'] ?? ''); ?></td>
            <td><?php echo e($m['email'] ?? ''); ?></td>
            <td>
              <a class="btn" href="<?php echo e(APP_BASE_URL); ?>/members/edit.php?id=<?php echo (int)$m['id']; ?>">Edit</a>
              <a class="btn" href="<?php echo e(APP_BASE_URL); ?>/members/enroll_face.php?id=<?php echo (int)$m['id']; ?>">Enroll Face</a>
              <?php if (is_admin()): ?>
                <form method="post" style="display:inline" onsubmit="return confirm('Delete member?')">
                  <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                  <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
                  <button class="btn danger" name="delete" value="1">Delete</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>

