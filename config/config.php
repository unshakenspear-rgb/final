<?php
declare(strict_types=1);

// Database connection settings
define('DB_HOST', getenv('SDA_DB_HOST') ?: 'localhost');
define('DB_USER', getenv('SDA_DB_USER') ?: 'root');
define('DB_PASS', getenv('SDA_DB_PASS') ?: '');
define('DB_NAME', getenv('SDA_DB_NAME') ?: 'sda_mgmt');

// App settings
define('APP_NAME', 'SDA – Management System');
define('APP_BASE_URL', '/SAD/SDA/public');

// File storage
define('STORAGE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage');
define('LESSONS_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'lessons');
define('ATTENDANCE_IMAGES_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'attendance');

// Session settings
if (session_status() === PHP_SESSION_NONE) {
    session_name('sda_session');
    session_start();
}

// Ensure storage directories exist
foreach ([STORAGE_PATH, LESSONS_PATH, ATTENDANCE_IMAGES_PATH] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

// Common helper: sanitize output
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

