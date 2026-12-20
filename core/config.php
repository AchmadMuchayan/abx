<?php
/**
 * Java in Paradise - Application Configuration
 * Focus: High Security, Session Hardening, CSRF Protection
 */

// Prevent direct script execution without standard loader
if (session_status() === PHP_SESSION_NONE) {
    // Session cookie parameters for security
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Database Configuration
define('DB_TYPE', 'sqlite'); // Options: 'sqlite' or 'mysql'
define('DB_SQLITE_PATH', __DIR__ . '/../data/javain.sqlite');
define('DB_MYSQL_HOST', '127.0.0.1');
define('DB_MYSQL_NAME', 'javain_db');
define('DB_MYSQL_USER', 'root');
define('DB_MYSQL_PASS', '');

// Application constants
define('APP_NAME', 'Java in Paradise');
define('APP_TAGLINE', 'Edu-Tourisme, Eco-Luxury Glamping & Forest Cafe');
define('DEFAULT_ADMIN_PHONE', '6281234567890'); // Default WA for confirmation

// Dynamic Base URL detection
$scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$basePath = ($scriptName === '/' || $scriptName === '\\') ? '' : rtrim($scriptName, '/');
// Normalize if inside /admin
if (substr($basePath, -6) === '/admin') {
    $basePath = substr($basePath, 0, -6);
}
define('BASE_URL', $basePath);

/**
 * CSRF Protection Helpers
 */
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    $token = get_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash message helper
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
