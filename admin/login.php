<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

// If already logged in, redirect to dashboard
if (is_admin_logged_in()) {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        $error = 'Token keamanan CSRF tidak valid. Silakan coba kembali.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Username dan password wajib diisi.';
        } else {
            $result = attempt_admin_login($username, $password);
            if ($result['success']) {
                header('Location: ' . BASE_URL . '/admin/index.php');
                exit;
            } else {
                $error = $result['error'];
            }
        }
    }
}

$siteName = get_setting('site_name', APP_NAME);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator - <?= e($siteName) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body style="background: linear-gradient(135deg, #071910 0%, #103b25 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;">

    <div style="width: 100%; max-width: 440px; background: #ffffff; border-radius: 24px; padding: 40px 36px; box-shadow: 0 25px 50px rgba(0, 0, 0, 0.35);">
        
        <!-- Brand Header -->
        <div style="text-align: center; margin-bottom: 28px;">
            <div style="width: 58px; height: 58px; background: linear-gradient(135deg, #d4af37, #a8842e); border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; color: #071910; font-size: 1.8rem; margin-bottom: 14px; box-shadow: 0 8px 20px rgba(212, 175, 55, 0.4);">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h2 style="font-size: 1.55rem; color: #071910; margin-bottom: 6px;">Portal Administrator</h2>
            <p style="font-size: 0.86rem; color: #64748b;">Java in Paradise Edu-Tourisme &amp; Glamping</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="admin-alert admin-alert-danger">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <div><?= e($error) ?></div>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/admin/login.php" method="POST">
            <?= csrf_field() ?>

            <div class="admin-form-group">
                <label for="username"><i class="bi bi-person"></i> Username</label>
                <input type="text" id="username" name="username" class="admin-input" placeholder="Masukkan username admin" required autofocus>
            </div>

            <div class="admin-form-group">
                <label for="password"><i class="bi bi-key"></i> Password</label>
                <input type="password" id="password" name="password" class="admin-input" placeholder="Masukkan kata sandi" required>
            </div>

            <button type="submit" class="btn btn-gold" style="width: 100%; padding: 13px; border-radius: 10px; font-weight: 700; margin-top: 10px;">
                <i class="bi bi-box-arrow-in-right"></i> Masuk ke Dashboard
            </button>
        </form>

        <div style="text-align: center; margin-top: 24px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 0.82rem; color: #64748b;">
            <div style="margin-bottom: 8px;">
                Akun Standar Default:<br>
                <strong>admin</strong> / <strong>Paradise@2026!</strong>
            </div>
            <a href="<?= BASE_URL ?>/" style="color: var(--admin-primary); font-weight: 600;">
                <i class="bi bi-arrow-left"></i> Kembali ke Website
            </a>
        </div>

    </div>

</body>
</html>
