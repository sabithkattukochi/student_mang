<?php
/**
 * ============================================================
 * Application Configuration
 * Student Management System (MCA Portfolio Project)
 * ============================================================
 * Centralizes application constants, dynamic base URL detection,
 * timezone, upload paths, and secure session defaults.
 */

// Prevent direct script execution if needed later
if (!defined('APP_INIT')) {
    define('APP_INIT', true);
}

// Application Metadata
define('APP_NAME', 'EduCore SMS');
define('APP_FULL_NAME', 'Student Management System');
define('APP_VERSION', '1.0.0');
define('INSTITUTION_NAME', 'Apex Institute of Computer Applications');

// Timezone (adjust to your region as needed)
date_default_timezone_set('Asia/Kolkata');

// Database Credentials (Default XAMPP configuration)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'student_management_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Filesystem Paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_STUDENTS_DIR', ROOT_PATH . '/uploads/students');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB

// Dynamic Base URL Detection
// Works automatically whether placed at:
//   http://localhost/student-management-system/
//   http://localhost/student%20management/
//   http://localhost:8000/
if (!defined('BASE_URL')) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Normalize paths for Windows & Linux compatibility
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim(realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT'], '/')) : '';
    $appRoot = str_replace('\\', '/', rtrim(realpath(ROOT_PATH) ?: ROOT_PATH, '/'));

    $subPath = '';
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $subPath = substr($appRoot, strlen($docRoot));
    }

    // Properly encode spaces in folder names (e.g., "student management")
    $segments = array_filter(explode('/', trim($subPath, '/')), 'strlen');
    $encodedPath = empty($segments) ? '' : '/' . implode('/', array_map('rawurlencode', $segments));

    define('BASE_URL', $scheme . '://' . $host . $encodedPath);
    define('BASE_PATH', $encodedPath);
}

// Pagination Defaults
define('DEFAULT_PER_PAGE', 10);

// Error Reporting
// Keep display_errors enabled for local XAMPP development; disable in production.
define('APP_DEBUG', true);
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Secure Session Initialization Helper
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isSecureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isSecureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('EDUCORE_SESSID');
    session_start();
}
