<?php
declare(strict_types=1);
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e(APP_NAME); ?></title>
  <link rel="stylesheet" href="<?php echo e(APP_BASE_URL); ?>/assets/css/styles.css">
</head>
<body class="has-sidebar">
  <header class="app-header">
    <div class="container">
      <div class="header-inner">
        <div class="brand-wrap">
          <h1 class="brand"><?php echo e(APP_NAME); ?></h1>
          <div class="muted small-sub">Palkan, Polomolok</div>
        </div>
        <?php if (current_user()): ?>
          <div class="user-info">
            <span><?php echo e(current_user()['username']); ?> (<?php echo e(current_user()['role']); ?>)</span>
            <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/portal/index.php">Member Portal</a>
            <a class="btn" href="<?php echo e(APP_BASE_URL); ?>/logout.php">Logout</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </header>
  <?php if (current_user()): require __DIR__ . DIRECTORY_SEPARATOR . 'nav.php'; endif; ?>
  <main class="container">
