<?php
declare(strict_types=1);
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';

$conn = db_connect();

// Ensure users table exists (installer-lite)
$conn->query("CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','clerk','viewer') NOT NULL DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// If no users exist, show bootstrap admin creation form
$res = $conn->query("SELECT COUNT(*) as c FROM users");
$needs_admin = ((int)$res->fetch_assoc()['c']) === 0;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($needs_admin && isset($_POST['create_admin'])) {
        $u = trim($_POST['username'] ?? '');
        $p = trim($_POST['password'] ?? '');
        if ($u && $p) {
            $hash = password_hash($p, PASSWORD_BCRYPT);
            $stmt = db_prepare($conn, "INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'admin')");
            $stmt->bind_param('ss', $u, $hash);
            if ($stmt->execute()) {
                header('Location: ' . APP_BASE_URL . '/login.php');
                exit;
            } else {
                $error = 'Failed to create admin: ' . e($conn->error);
            }
        } else {
            $error = 'Username and password are required.';
        }
    } else {
        $u = trim($_POST['username'] ?? '');
        $p = trim($_POST['password'] ?? '');
        $stmt = db_prepare($conn, "SELECT * FROM users WHERE username = ?");
        $stmt->bind_param('s', $u);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($p, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'username' => $user['username'],
                'role' => $user['role']
            ];
            header('Location: ' . APP_BASE_URL . '/index.php');
            exit;
        } else {
            $error = 'Invalid credentials.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e(APP_NAME); ?> – Login</title>
  <link rel="stylesheet" href="<?php echo e(APP_BASE_URL); ?>/assets/css/styles.css">
  <style>.center{max-width:420px;margin:8vh auto}</style>
</head>
<body>
  <main class="container center">
    <h2><?php echo e(APP_NAME); ?></h2>
    <?php if ($error): ?><div class="notice err"><?php echo e($error); ?></div><?php endif; ?>
    <?php if ($needs_admin): ?>
      <div class="notice">No users found. Create the first admin account.</div>
      <form method="post">
        <div class="form-row">
          <div>
            <label>Username</label>
            <input name="username" type="text" required>
          </div>
        </div>
        <div class="form-row">
          <div>
            <label>Password</label>
            <input name="password" type="password" required>
          </div>
        </div>
        <button class="btn ok" type="submit" name="create_admin" value="1">Create Admin</button>
      </form>
    <?php else: ?>
      <form method="post">
        <div class="form-row">
          <div>
            <label>Username</label>
            <input name="username" type="text" required>
          </div>
        </div>
        <div class="form-row">
          <div>
            <label>Password</label>
            <input name="password" type="password" required>
          </div>
        </div>
        <button class="btn" type="submit">Login</button>
      </form>
    <?php endif; ?>
  </main>
</body>
</html>

