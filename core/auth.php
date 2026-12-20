<?php
/**
 * Java in Paradise - Authentication & Brute Force Shield
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

function is_admin_logged_in() {
    return isset($_SESSION['admin_user_id']) && !empty($_SESSION['admin_user_id']);
}

function require_admin() {
    if (!is_admin_logged_in()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function get_logged_in_admin() {
    if (!is_admin_logged_in()) return null;
    return [
        'id' => $_SESSION['admin_user_id'],
        'username' => $_SESSION['admin_username'] ?? '',
        'full_name' => $_SESSION['admin_full_name'] ?? 'Administrator',
        'role' => $_SESSION['admin_role'] ?? 'admin'
    ];
}

function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function check_brute_force_lockout() {
    $pdo = get_db_connection();
    $ip = get_client_ip();
    
    // Check attempts within 15 minutes
    $stmt = $pdo->prepare("SELECT attempts, strftime('%s', 'now') - strftime('%s', last_attempt) as diff_sec FROM login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip]);
    $row = $stmt->fetch();

    if ($row) {
        // If attempts >= 5 and diff_sec < 900 (15 minutes)
        if ($row['attempts'] >= 5 && $row['diff_sec'] < 900) {
            $remainingMinutes = ceil((900 - $row['diff_sec']) / 60);
            return [
                'locked' => true,
                'message' => "Terlalu banyak percobaan login gagal. Demi keamanan, silakan tunggu {$remainingMinutes} menit lagi sebelum mencoba kembali."
            ];
        }
        // If more than 15 mins passed, reset attempts
        if ($row['diff_sec'] >= 900) {
            $stmtReset = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
            $stmtReset->execute([$ip]);
        }
    }

    return ['locked' => false];
}

function record_failed_login() {
    $pdo = get_db_connection();
    $ip = get_client_ip();
    $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, attempts, last_attempt) VALUES (?, 1, CURRENT_TIMESTAMP)
        ON CONFLICT(ip_address) DO UPDATE SET attempts = attempts + 1, last_attempt = CURRENT_TIMESTAMP");
    $stmt->execute([$ip]);
}

function clear_login_attempts() {
    $pdo = get_db_connection();
    $ip = get_client_ip();
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip]);
}

function attempt_admin_login($username, $password) {
    // Check brute force
    $lockStatus = check_brute_force_lockout();
    if ($lockStatus['locked']) {
        return ['success' => false, 'error' => $lockStatus['message']];
    }

    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
    $stmt->execute([trim($username)]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        // Successful login
        clear_login_attempts();
        
        // Prevent Session Fixation
        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['admin_user_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_full_name'] = $admin['full_name'];
        $_SESSION['admin_role'] = $admin['role'];

        // Update last login
        $stmtUpdate = $pdo->prepare("UPDATE admins SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
        $stmtUpdate->execute([$admin['id']]);

        return ['success' => true];
    }

    // Failed login
    record_failed_login();
    return ['success' => false, 'error' => 'Username atau password yang Anda masukkan salah.'];
}

function logout_admin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    unset($_SESSION['admin_user_id']);
    unset($_SESSION['admin_username']);
    unset($_SESSION['admin_full_name']);
    unset($_SESSION['admin_role']);
    if (!headers_sent()) {
        session_regenerate_id(true);
    }
}
