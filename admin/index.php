<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

require_admin();
$adminUser = get_logged_in_admin();
$pdo = get_db_connection();

// Quick Status Update if submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_confirm') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $bookingId = (int)$_POST['booking_id'];
        $stmtUpdate = $pdo->prepare("UPDATE bookings SET status = 'Confirmed', confirmed_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmtUpdate->execute([$bookingId]);
        set_flash('success', 'Status reservasi berhasil diubah menjadi Confirmed (Terkonfirmasi).');
        header('Location: ' . BASE_URL . '/admin/index.php');
        exit;
    }
}

// Calculate Statistics
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$pendingBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Pending'")->fetchColumn();
$confirmedBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Confirmed'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT SUM(grand_total) FROM bookings WHERE status IN ('Confirmed', 'Completed')")->fetchColumn() ?: 0;
$totalUnits = $pdo->query("SELECT COUNT(*) FROM glamping_types")->fetchColumn();

// Fetch 8 Most Recent Bookings
$stmtRecent = $pdo->query("SELECT b.*, g.name as glamping_name 
    FROM bookings b 
    LEFT JOIN glamping_types g ON b.glamping_id = g.id 
    ORDER BY b.id DESC LIMIT 8");
$recentBookings = $stmtRecent->fetchAll();

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include __DIR__ . '/inc_nav.php'; ?>

    <!-- Main Content -->
    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--admin-primary);">Ringkasan Manajemen Resort</h2>
            </div>
            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="text-align: right;">
                    <div style="font-weight: 700; font-size: 0.9rem;"><?= e($adminUser['full_name']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--admin-muted); text-transform: uppercase;">Super Admin</div>
                </div>
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: 800; color: var(--admin-primary);">
                    <?= strtoupper(substr($adminUser['username'], 0, 1)) ?>
                </div>
            </div>
        </header>

        <main class="admin-body">
            
            <?php if ($flash): ?>
                <div class="admin-alert admin-alert-<?= $flash['type'] ?>">
                    <i class="bi bi-info-circle-fill"></i>
                    <div><?= e($flash['message']) ?></div>
                </div>
            <?php endif; ?>

            <!-- Stats Overview Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon gold">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $pendingBookings ?></div>
                        <div class="stat-label">Menunggu Verifikasi QRIS</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $confirmedBookings ?></div>
                        <div class="stat-label">Reservasi Terkonfirmasi</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= format_rupiah($totalRevenue) ?></div>
                        <div class="stat-label">Total Pendapatan Terverifikasi</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="bi bi-houses"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $totalUnits ?></div>
                        <div class="stat-label">Tipe Unit Glamping Aktif</div>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings Table -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3><i class="bi bi-receipt"></i> Reservasi Terbaru Masuk</h3>
                    <div style="display: flex; gap: 10px;">
                        <a href="<?= BASE_URL ?>/admin/bookings.php" class="btn-sm btn-admin-outline">
                            Lihat Semua Reservasi <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Nama Tamu &amp; Kontak</th>
                                <th>Unit Glamping</th>
                                <th>Check-In &amp; Check-Out</th>
                                <th>Total QRIS</th>
                                <th>Status</th>
                                <th>Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentBookings)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--admin-muted); padding: 40px;">
                                    Belum ada data reservasi yang masuk.
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($recentBookings as $b): ?>
                                <tr>
                                    <td>
                                        <strong style="font-family: monospace; font-size: 0.95rem; color: var(--admin-primary);">
                                            #<?= e($b['booking_code']) ?>
                                        </strong>
                                        <div style="font-size: 0.75rem; color: var(--admin-muted);"><?= date('d/m/Y H:i', strtotime($b['created_at'])) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--admin-text);"><?= e($b['guest_name']) ?></div>
                                        <div style="font-size: 0.8rem; color: var(--admin-muted); display: flex; align-items: center; gap: 4px;">
                                            <i class="bi bi-whatsapp" style="color: #25d366;"></i> <?= e($b['guest_phone']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600; color: var(--admin-primary);"><?= e($b['glamping_name'] ?: 'Glamping') ?></span>
                                        <div style="font-size: 0.78rem; color: var(--admin-muted);"><?= $b['total_guests'] ?> Tamu (<?= $b['total_nights'] ?> Malam)</div>
                                    </td>
                                    <td>
                                        <div><strong>In:</strong> <?= format_date_id($b['check_in']) ?></div>
                                        <div style="font-size: 0.82rem; color: var(--admin-muted);"><strong>Out:</strong> <?= format_date_id($b['check_out']) ?></div>
                                    </td>
                                    <td>
                                        <strong style="font-size: 0.95rem; color: var(--admin-text);"><?= format_rupiah($b['grand_total']) ?></strong>
                                        <div style="font-size: 0.72rem; color: var(--admin-muted);">Kode Unik: <?= $b['unique_code'] ?></div>
                                    </td>
                                    <td>
                                        <?php if ($b['status'] === 'Confirmed'): ?>
                                            <span class="badge badge-confirmed"><i class="bi bi-check-circle-fill"></i> Confirmed</span>
                                        <?php elseif ($b['status'] === 'Cancelled'): ?>
                                            <span class="badge badge-cancelled"><i class="bi bi-x-circle-fill"></i> Cancelled</span>
                                        <?php elseif ($b['status'] === 'Completed'): ?>
                                            <span class="badge badge-completed"><i class="bi bi-flag-fill"></i> Selesai</span>
                                        <?php else: ?>
                                            <span class="badge badge-pending"><i class="bi bi-hourglass-split"></i> Pending QRIS</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 6px;">
                                            <!-- Direct WhatsApp to Guest -->
                                            <a href="<?= generate_admin_chat_guest_url($b['guest_phone'], $b['booking_code'], $b['guest_name']) ?>" target="_blank" class="btn-sm btn-admin-wa" title="Chat Tamu via WhatsApp">
                                                <i class="bi bi-whatsapp"></i> WA
                                            </a>

                                            <?php if ($b['status'] === 'Pending'): ?>
                                            <form action="<?= BASE_URL ?>/admin/index.php" method="POST" style="display: inline;" onsubmit="return confirm('Konfirmasi bahwa pembayaran QRIS telah diterima?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="quick_confirm">
                                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                <button type="submit" class="btn-sm btn-admin-success" title="Konfirmasi Pembayaran">
                                                    <i class="bi bi-check-lg"></i> Terima
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Management Shortcuts -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
                <div class="admin-card" style="padding: 24px;">
                    <h4 style="font-size: 1.05rem; margin-bottom: 8px; color: var(--admin-primary);"><i class="bi bi-plus-circle-fill"></i> Kelola Tipe Glamping</h4>
                    <p style="font-size: 0.85rem; color: var(--admin-muted); margin-bottom: 16px;">
                        Tambah unit tenda baru, atur tarif per malam, kapasitas, dan checklist fasilitas lengkap.
                    </p>
                    <a href="<?= BASE_URL ?>/admin/glamping.php" class="btn-sm btn-admin-primary">
                        Buka Manajemen Glamping &rarr;
                    </a>
                </div>

                <div class="admin-card" style="padding: 24px;">
                    <h4 style="font-size: 1.05rem; margin-bottom: 8px; color: var(--admin-primary);"><i class="bi bi-qr-code-scan"></i> Kode QRIS &amp; WhatsApp CS</h4>
                    <p style="font-size: 0.85rem; color: var(--admin-muted); margin-bottom: 16px;">
                        Perbarui gambar barcode QRIS destinasi Anda dan ganti nomor WhatsApp tujuan konfirmasi tamu.
                    </p>
                    <a href="<?= BASE_URL ?>/admin/settings.php" class="btn-sm btn-admin-outline">
                        Buka Pengaturan &rarr;
                    </a>
                </div>
            </div>

        </main>
    </div>
</div>

</body>
</html>
