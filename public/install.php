<?php
declare(strict_types=1);
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
$conn = db_connect();
$schema = file_get_contents(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'schema.sql');
$ok = true; $err = '';
if ($schema) {
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $stmtSql) {
        if (!$conn->query($stmtSql)) {
            $ok = false;
            $err = $conn->error;
            break;
        }
    }
} else {
    $ok = false;
    $err = 'Failed to read schema.sql';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Install – <?php echo e(APP_NAME); ?></title>
  <link rel="stylesheet" href="<?php echo e(APP_BASE_URL); ?>/assets/css/styles.css">
</head>
<body>
  <main class="container">
    <h2>Installation</h2>
    <?php if ($ok): ?>
      <div class="notice ok">Database initialized successfully.</div>
      <p><a class="btn" href="<?php echo e(APP_BASE_URL); ?>/login.php">Proceed to Login</a></p>
    <?php else: ?>
      <div class="notice err">Installation failed: <?php echo e($err); ?></div>
    <?php endif; ?>
  </main>
</body>
</html>

