<?php
declare(strict_types=1);
$path = $_SERVER['REQUEST_URI'] ?? '';
function nav_active(string $needle, string $path): string {
  return strpos($path, $needle) !== false ? ' active' : '';
}
?>
<nav class="app-nav">
  <div class="container">
    <div class="sidebar-brand">
      <div class="title">SDA Church</div>
      <div class="muted sub"></div>
    </div>
    <a class="nav-item<?php echo nav_active('/index.php', $path); ?>" href="<?php echo e(APP_BASE_URL); ?>/index.php">
      <span class="icon">🏠</span><span>Dashboard</span>
    </a>
    <a class="nav-item<?php echo nav_active('/members/', $path); ?>" href="<?php echo e(APP_BASE_URL); ?>/members/list.php">
      <span class="icon">👥</span><span>Members</span>
    </a>
    <a class="nav-item<?php echo nav_active('/attendance/', $path); ?>" href="<?php echo e(APP_BASE_URL); ?>/attendance/record.php">
      <span class="icon">📷</span><span>Attendance</span>
    </a>
    <a class="nav-item<?php echo nav_active('/contributions/', $path); ?>" href="<?php echo e(APP_BASE_URL); ?>/contributions/list.php">
      <span class="icon">💰</span><span>Finances</span>
    </a>
    <a class="nav-item<?php echo nav_active('/lessons/', $path); ?>" href="<?php echo e(APP_BASE_URL); ?>/lessons/list.php">
      <span class="icon">📖</span><span>Weekly Lessons</span>
    </a>
    <a class="nav-item<?php echo nav_active('/events/', $path); ?>" href="<?php echo e(APP_BASE_URL); ?>/events/list.php">
      <span class="icon">🗓️</span><span>Events</span>
    </a>
    <div class="sidebar-foot muted">SDA Palkan Management System</div>
  </div>
</nav>
