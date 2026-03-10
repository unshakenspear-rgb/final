<?php
declare(strict_types=1);
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
$_SESSION = [];
session_destroy();
header('Location: ' . APP_BASE_URL . '/login.php');
exit;

