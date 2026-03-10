<?php
declare(strict_types=1);
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e(APP_NAME); ?> – Member Portal</title>
  <link rel="stylesheet" href="<?php echo e(APP_BASE_URL); ?>/assets/css/styles.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <h1 class="brand"><?php echo e(APP_NAME); ?> – Member Portal</h1>
      <nav style="margin-left:auto">
        <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/portal/index.php">Home</a>
        <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/portal/events.php">Calendar</a>
        <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/portal/lessons.php">Weekly Lessons</a>
      </nav>
    </div>
  </header>
  <main class="container">
