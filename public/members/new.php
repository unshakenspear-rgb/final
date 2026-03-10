<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fn = trim($_POST['first_name'] ?? '');
    $ln = trim($_POST['last_name'] ?? '');
    $birth = $_POST['birthdate'] ?: null;
    $addr = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bapt = $_POST['baptism_date'] ?: null;
    $status = $_POST['status'] ?? 'active';
    if ($fn && $ln) {
        $stmt = db_prepare($conn, "INSERT INTO members (first_name, last_name, birthdate, address, phone, email, baptism_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssssss', $fn, $ln, $birth, $addr, $phone, $email, $bapt, $status);
        if ($stmt->execute()) {
            header('Location: ' . APP_BASE_URL . '/members/list.php');
            exit;
        } else {
            $error = 'Failed to add member: ' . e($conn->error);
        }
    } else {
        $error = 'First and last name are required.';
    }
}
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
  <div class="card">
    <h3>Add Member</h3>
    <?php if ($error): ?><div class="notice err"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-row">
        <div><label>First Name</label><input name="first_name" required></div>
        <div><label>Last Name</label><input name="last_name" required></div>
      </div>
      <div class="form-row">
        <div><label>Birthdate</label><input type="date" name="birthdate"></div>
        <div><label>Baptism Date</label><input type="date" name="baptism_date"></div>
      </div>
      <div class="form-row">
        <div><label>Phone</label><input name="phone"></div>
        <div><label>Email</label><input name="email" type="text"></div>
      </div>
      <div class="form-row">
        <div><label>Address</label><input name="address"></div>
        <div>
          <label>Status</label>
          <select name="status">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="visitor">Visitor</option>
          </select>
        </div>
      </div>
      <button class="btn ok">Save</button>
      <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/members/list.php">Cancel</a>
    </form>
  </div>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>

