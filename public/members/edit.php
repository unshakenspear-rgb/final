<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();

$id = (int)($_GET['id'] ?? 0);
$stmt = db_prepare($conn, "SELECT * FROM members WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
if (!$member) {
    http_response_code(404); die('Member not found');
}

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
        $stmt = db_prepare($conn, "UPDATE members SET first_name=?, last_name=?, birthdate=?, address=?, phone=?, email=?, baptism_date=?, status=? WHERE id=?");
        $stmt->bind_param('ssssssssi', $fn, $ln, $birth, $addr, $phone, $email, $bapt, $status, $id);
        if ($stmt->execute()) {
            header('Location: ' . APP_BASE_URL . '/members/list.php');
            exit;
        } else {
            $error = 'Failed to update member: ' . e($conn->error);
        }
    } else {
        $error = 'First and last name are required.';
    }
}
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
  <div class="card">
    <h3>Edit Member</h3>
    <?php if ($error): ?><div class="notice err"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-row">
        <div><label>First Name</label><input name="first_name" required value="<?php echo e($member['first_name']); ?>"></div>
        <div><label>Last Name</label><input name="last_name" required value="<?php echo e($member['last_name']); ?>"></div>
      </div>
      <div class="form-row">
        <div><label>Birthdate</label><input type="date" name="birthdate" value="<?php echo e($member['birthdate']); ?>"></div>
        <div><label>Baptism Date</label><input type="date" name="baptism_date" value="<?php echo e($member['baptism_date']); ?>"></div>
      </div>
      <div class="form-row">
        <div><label>Phone</label><input name="phone" value="<?php echo e($member['phone']); ?>"></div>
        <div><label>Email</label><input name="email" type="text" value="<?php echo e($member['email']); ?>"></div>
      </div>
      <div class="form-row">
        <div><label>Address</label><input name="address" value="<?php echo e($member['address']); ?>"></div>
        <div>
          <label>Status</label>
          <select name="status">
            <option value="active" <?php echo $member['status']==='active'?'selected':''; ?>>Active</option>
            <option value="inactive" <?php echo $member['status']==='inactive'?'selected':''; ?>>Inactive</option>
            <option value="visitor" <?php echo $member['status']==='visitor'?'selected':''; ?>>Visitor</option>
          </select>
        </div>
      </div>
      <button class="btn ok">Update</button>
      <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/members/list.php">Cancel</a>
    </form>
  </div>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>

