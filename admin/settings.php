<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

require_admin();
$pdo = get_db_connection();
$flash = get_flash();
$errors = [];

// Handle General Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF tidak valid.';
    } else {
        $formType = $_POST['form_type'] ?? '';

        if ($formType === 'general_settings') {
            $siteName = trim($_POST['site_name'] ?? '');
            $siteTagline = trim($_POST['site_tagline'] ?? '');
            $whatsapp = trim($_POST['whatsapp_number'] ?? '');
            $qrisName = trim($_POST['qris_merchant_name'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $bankName = trim($_POST['bank_name'] ?? '');
            $bankAccount = trim($_POST['bank_account'] ?? '');
            $bankHolder = trim($_POST['bank_holder'] ?? '');

            if (empty($siteName)) $errors[] = 'Nama destinasi tidak boleh kosong.';
            if (empty($whatsapp)) $errors[] = 'Nomor WhatsApp admin wajib diisi untuk konfirmasi tamu.';

            // Handle QRIS Image Upload if uploaded
            if (isset($_FILES['qris_image']) && $_FILES['qris_image']['error'] === UPLOAD_ERR_OK) {
                $upload = handle_secure_upload($_FILES['qris_image'], 'uploads');
                if ($upload['success']) {
                    update_setting('qris_image', $upload['file_path']);
                } else {
                    $errors[] = 'Upload barcode QRIS gagal: ' . $upload['error'];
                }
            }

            if (empty($errors)) {
                update_setting('site_name', $siteName);
                update_setting('site_tagline', $siteTagline);
                update_setting('whatsapp_number', $whatsapp);
                update_setting('qris_merchant_name', $qrisName);
                update_setting('address', $address);
                update_setting('email', $email);
                update_setting('bank_name', $bankName);
                update_setting('bank_account', $bankAccount);
                update_setting('bank_holder', $bankHolder);

                set_flash('success', 'Pengaturan destinasi, QRIS, dan kontak WhatsApp berhasil diperbarui.');
                header('Location: ' . BASE_URL . '/admin/settings.php');
                exit;
            }
        } elseif ($formType === 'change_password') {
            $currentPass = $_POST['current_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            $admin = get_logged_in_admin();
            $stmtAdmin = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
            $stmtAdmin->execute([$admin['id']]);
            $dbHash = $stmtAdmin->fetchColumn();

            if (!password_verify($currentPass, $dbHash)) {
                $errors[] = 'Kata sandi saat ini tidak sesuai.';
            } elseif (strlen($newPass) < 8) {
                $errors[] = 'Kata sandi baru minimal 8 karakter.';
            } elseif ($newPass !== $confirmPass) {
                $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
            } else {
                $newHash = password_hash($newPass, PASSWORD_BCRYPT);
                $stmtUpdate = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
                $stmtUpdate->execute([$newHash, $admin['id']]);

                set_flash('success', 'Kata sandi administrator berhasil diubah.');
                header('Location: ' . BASE_URL . '/admin/settings.php');
                exit;
            }
        }
    }
}

// Current Settings
$siteName = get_setting('site_name', APP_NAME);
$siteTagline = get_setting('site_tagline', APP_TAGLINE);
$whatsapp = get_setting('whatsapp_number', DEFAULT_ADMIN_PHONE);
$qrisName = get_setting('qris_merchant_name', 'JAVA IN PARADISE');
$qrisImage = get_setting('qris_image', 'assets/images/qris_sample.svg');
$address = get_setting('address', '');
$email = get_setting('email', '');
$bankName = get_setting('bank_name', 'BCA');
$bankAccount = get_setting('bank_account', '827-091-2384');
$bankHolder = get_setting('bank_holder', 'Java in Paradise Official');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Destinasi &amp; Pembayaran - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>

<div class="admin-wrapper">
    <?php include __DIR__ . '/inc_nav.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--admin-primary);">Konfigurasi QRIS &amp; WhatsApp CS</h2>
            </div>
        </header>

        <main class="admin-body">
            
            <?php if ($flash): ?>
                <div class="admin-alert admin-alert-<?= $flash['type'] ?>">
                    <i class="bi bi-check-circle-fill"></i>
                    <div><?= e($flash['message']) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="admin-alert admin-alert-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>
                        <strong>Peringatan:</strong>
                        <ul style="padding-left: 20px; margin-top: 4px;">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid-2">
                <!-- General & WhatsApp/QRIS Settings -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="bi bi-gear-fill"></i> Informasi Destinasi &amp; WhatsApp Reservasi</h3>
                    </div>

                    <div style="padding: 24px;">
                        <form action="<?= BASE_URL ?>/admin/settings.php" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_type" value="general_settings">

                            <div class="admin-form-group">
                                <label for="whatsapp_number" style="color: #166534;">
                                    <i class="bi bi-whatsapp"></i> Nomor WhatsApp Resmi Admin (Konfirmasi Tamu) *
                                </label>
                                <input type="text" id="whatsapp_number" name="whatsapp_number" class="admin-input" 
                                       placeholder="6281234567890" 
                                       value="<?= e($whatsapp) ?>" required>
                                <small style="color: var(--admin-muted); display: block; margin-top: 4px;">
                                    *Format dengan awalan kode negara 62 (contoh: 6281234567890). Semua tombol "Konfirmasi via WhatsApp" di website akan mengarah ke nomor ini.
                                </small>
                            </div>

                            <div class="admin-form-group">
                                <label for="site_name">Nama Destinasi Wisata</label>
                                <input type="text" id="site_name" name="site_name" class="admin-input" value="<?= e($siteName) ?>" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="site_tagline">Slogan / Tagline</label>
                                <input type="text" id="site_tagline" name="site_tagline" class="admin-input" value="<?= e($siteTagline) ?>">
                            </div>

                            <div class="admin-form-group">
                                <label for="address">Alamat Lengkap Destinasi</label>
                                <input type="text" id="address" name="address" class="admin-input" value="<?= e($address) ?>">
                            </div>

                            <div class="admin-form-group">
                                <label for="email">Email Layanan Reservasi</label>
                                <input type="email" id="email" name="email" class="admin-input" value="<?= e($email) ?>">
                            </div>

                            <hr style="border: 0; border-top: 1px solid var(--admin-border); margin: 24px 0;">

                            <h4 style="font-size: 1.05rem; margin-bottom: 16px; color: var(--admin-primary);">
                                <i class="bi bi-qr-code-scan"></i> Barcode QRIS &amp; Rekening Bank
                            </h4>

                            <div class="admin-form-group">
                                <label for="qris_merchant_name">Nama Merchant QRIS</label>
                                <input type="text" id="qris_merchant_name" name="qris_merchant_name" class="admin-input" value="<?= e($qrisName) ?>">
                            </div>

                            <div class="admin-form-group">
                                <label for="qris_image">Ganti Gambar Barcode QRIS</label>
                                <input type="file" id="qris_image" name="qris_image" class="admin-input" accept="image/jpeg,image/png,image/webp,image/svg+xml">
                                <div style="display: flex; align-items: center; gap: 14px; margin-top: 10px;">
                                    <img src="<?= BASE_URL ?>/<?= e($qrisImage) ?>" style="width: 80px; border-radius: 8px; border: 1px solid #ccc;" alt="QRIS">
                                    <span style="font-size: 0.8rem; color: var(--admin-muted);">Barcode aktif saat ini: <?= e($qrisImage) ?></span>
                                </div>
                            </div>

                            <div class="grid-2">
                                <div class="admin-form-group">
                                    <label for="bank_name">Nama Bank Alternatif</label>
                                    <input type="text" id="bank_name" name="bank_name" class="admin-input" value="<?= e($bankName) ?>">
                                </div>
                                <div class="admin-form-group">
                                    <label for="bank_account">Nomor Rekening</label>
                                    <input type="text" id="bank_account" name="bank_account" class="admin-input" value="<?= e($bankAccount) ?>">
                                </div>
                            </div>

                            <div class="admin-form-group">
                                <label for="bank_holder">Atas Nama Pemilik Rekening</label>
                                <input type="text" id="bank_holder" name="bank_holder" class="admin-input" value="<?= e($bankHolder) ?>">
                            </div>

                            <button type="submit" class="btn-sm btn-admin-primary" style="padding: 12px 24px; font-size: 0.95rem;">
                                <i class="bi bi-save"></i> Simpan Pengaturan
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Admin Security / Change Password -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="bi bi-shield-lock-fill"></i> Keamanan Akun &amp; Ganti Password</h3>
                    </div>

                    <div style="padding: 24px;">
                        <form action="<?= BASE_URL ?>/admin/settings.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_type" value="change_password">

                            <div class="admin-form-group">
                                <label for="current_password">Password Saat Ini *</label>
                                <input type="password" id="current_password" name="current_password" class="admin-input" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="new_password">Password Baru * (Min 8 Karakter)</label>
                                <input type="password" id="new_password" name="new_password" class="admin-input" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="confirm_password">Ulangi Password Baru *</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="admin-input" required>
                            </div>

                            <button type="submit" class="btn-sm btn-admin-outline" style="padding: 10px 20px;">
                                <i class="bi bi-key-fill"></i> Perbarui Kata Sandi
                            </button>
                        </form>

                        <div style="margin-top: 30px; padding: 18px; background: #f8fafc; border-radius: 12px; border: 1px solid var(--admin-border);">
                            <h5 style="font-size: 0.9rem; margin-bottom: 8px; color: var(--admin-primary);"><i class="bi bi-info-square"></i> Fitur Keamanan Terpasang:</h5>
                            <ul style="font-size: 0.82rem; color: var(--admin-muted); padding-left: 18px; line-height: 1.6;">
                                <li>Prepared Statement PDO (Bebas SQL Injection)</li>
                                <li>CSRF Token Validation di semua formulir</li>
                                <li>Session Fixation Shield &amp; HTTP-only Cookie</li>
                                <li>Perlindungan Brute-force Login Lockout otomatis</li>
                                <li>Folder Database terlindung dari akses web langsung</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

</body>
</html>
