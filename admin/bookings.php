<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

require_admin();
$pdo = get_db_connection();
$flash = get_flash();

// Handle Status Change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $bookingId = (int)$_POST['booking_id'];
        $newStatus = $_POST['new_status'] ?? '';
        
        $allowedStatuses = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
        if (in_array($newStatus, $allowedStatuses)) {
            $stmt = $pdo->prepare("UPDATE bookings SET status = ?, confirmed_at = CASE WHEN ? = 'Confirmed' THEN CURRENT_TIMESTAMP ELSE confirmed_at END WHERE id = ?");
            $stmt->execute([$newStatus, $newStatus, $bookingId]);
            set_flash('success', "Status reservasi berhasil diubah menjadi: {$newStatus}");
        }
        header('Location: ' . BASE_URL . '/admin/bookings.php');
        exit;
    }
}

// Filter by status if query provided
$filter = trim($_GET['status'] ?? 'all');
$sql = "SELECT b.*, g.name as glamping_name 
        FROM bookings b 
        LEFT JOIN glamping_types g ON b.glamping_id = g.id ";

$params = [];
if ($filter !== 'all' && in_array($filter, ['Pending', 'Confirmed', 'Completed', 'Cancelled'])) {
    $sql .= " WHERE b.status = ? ";
    $params[] = $filter;
}

$sql .= " ORDER BY b.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Reservasi &amp; Tiket - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>

<div class="admin-wrapper">
    <?php include __DIR__ . '/inc_nav.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--admin-primary);">Manajemen Reservasi &amp; Pembayaran QRIS</h2>
            </div>
            <div>
                <button onclick="window.print()" class="btn-sm btn-admin-outline">
                    <i class="bi bi-printer"></i> Cetak Laporan
                </button>
            </div>
        </header>

        <main class="admin-body">
            
            <?php if ($flash): ?>
                <div class="admin-alert admin-alert-<?= $flash['type'] ?>">
                    <i class="bi bi-check-circle-fill"></i>
                    <div><?= e($flash['message']) ?></div>
                </div>
            <?php endif; ?>

            <!-- Filter Status Bar -->
            <div style="display: flex; gap: 10px; margin-bottom: 24px; flex-wrap: wrap;">
                <a href="<?= BASE_URL ?>/admin/bookings.php?status=all" class="btn-sm <?= ($filter === 'all') ? 'btn-admin-primary' : 'btn-admin-outline' ?>">
                    Semua Reservasi
                </a>
                <a href="<?= BASE_URL ?>/admin/bookings.php?status=Pending" class="btn-sm <?= ($filter === 'Pending') ? 'btn-admin-primary' : 'btn-admin-outline' ?>">
                    <i class="bi bi-hourglass-split"></i> Pending QRIS
                </a>
                <a href="<?= BASE_URL ?>/admin/bookings.php?status=Confirmed" class="btn-sm <?= ($filter === 'Confirmed') ? 'btn-admin-primary' : 'btn-admin-outline' ?>">
                    <i class="bi bi-check-circle"></i> Terkonfirmasi
                </a>
                <a href="<?= BASE_URL ?>/admin/bookings.php?status=Completed" class="btn-sm <?= ($filter === 'Completed') ? 'btn-admin-primary' : 'btn-admin-outline' ?>">
                    <i class="bi bi-flag"></i> Selesai
                </a>
                <a href="<?= BASE_URL ?>/admin/bookings.php?status=Cancelled" class="btn-sm <?= ($filter === 'Cancelled') ? 'btn-admin-primary' : 'btn-admin-outline' ?>">
                    <i class="bi bi-x-circle"></i> Dibatalkan
                </a>
            </div>

            <!-- Bookings Table -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3><i class="bi bi-receipt-cutoff"></i> Data Seluruh Reservasi Tamu</h3>
                    <span style="font-size: 0.85rem; color: var(--admin-muted);">Ditemukan: <?= count($bookings) ?> Data</span>
                </div>

                <div style="overflow-x: auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Tamu</th>
                                <th>Unit Glamping</th>
                                <th>Jadwal Menginap</th>
                                <th>Tagihan QRIS</th>
                                <th>Status</th>
                                <th>Ubah Status</th>
                                <th>Chat WA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bookings)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; color: var(--admin-muted); padding: 40px;">
                                        Tidak ada data reservasi yang sesuai dengan filter.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($bookings as $b): ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>/booking-summary.php?code=<?= urlencode($b['booking_code']) ?>" target="_blank" style="font-family: monospace; font-weight: 800; color: var(--admin-primary); text-decoration: underline;" title="Buka Halaman Pembayaran">
                                            #<?= e($b['booking_code']) ?>
                                        </a>
                                        <div style="font-size: 0.75rem; color: var(--admin-muted);"><?= date('d/m/Y H:i', strtotime($b['created_at'])) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700;"><?= e($b['guest_name']) ?></div>
                                        <div style="font-size: 0.78rem; color: var(--admin-muted);"><?= e($b['guest_email']) ?></div>
                                        <div style="font-size: 0.82rem; color: #25d366; font-weight: 600;">
                                            <i class="bi bi-whatsapp"></i> <?= e($b['guest_phone']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--admin-primary);"><?= e($b['glamping_name'] ?: 'Glamping') ?></div>
                                        <div style="font-size: 0.78rem; color: var(--admin-muted);"><?= $b['total_guests'] ?> Tamu • <?= $b['total_nights'] ?> Malam</div>
                                        <?php if (!empty($b['extra_package_name'])): ?>
                                            <div style="font-size: 0.72rem; color: var(--admin-warning); font-weight: 600;">+ <?= e($b['extra_package_name']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($b['notes'])): ?>
                                            <div style="font-size: 0.75rem; color: #475569; font-style: italic; margin-top: 4px;">"<?= e($b['notes']) ?>"</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><strong>In:</strong> <?= format_date_id($b['check_in']) ?></div>
                                        <div style="font-size: 0.82rem; color: var(--admin-muted);"><strong>Out:</strong> <?= format_date_id($b['check_out']) ?></div>
                                    </td>
                                    <td>
                                        <strong style="font-size: 1rem; color: var(--admin-text);"><?= format_rupiah($b['grand_total']) ?></strong>
                                        <div style="font-size: 0.72rem; color: var(--admin-muted);">Kode Unik: <?= $b['unique_code'] ?></div>
                                    </td>
                                    <td>
                                        <?php if ($b['status'] === 'Confirmed'): ?>
                                            <span class="badge badge-confirmed"><i class="bi bi-check-circle-fill"></i> Terkonfirmasi</span>
                                        <?php elseif ($b['status'] === 'Cancelled'): ?>
                                            <span class="badge badge-cancelled"><i class="bi bi-x-circle-fill"></i> Dibatalkan</span>
                                        <?php elseif ($b['status'] === 'Completed'): ?>
                                            <span class="badge badge-completed"><i class="bi bi-flag-fill"></i> Selesai</span>
                                        <?php else: ?>
                                            <span class="badge badge-pending"><i class="bi bi-hourglass-split"></i> Pending QRIS</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form action="<?= BASE_URL ?>/admin/bookings.php" method="POST" style="display: flex; gap: 4px;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                            <select name="new_status" class="admin-select" style="padding: 4px 8px; font-size: 0.78rem; width: auto;" onchange="this.form.submit()">
                                                <option value="Pending" <?= ($b['status'] === 'Pending') ? 'selected' : '' ?>>Pending</option>
                                                <option value="Confirmed" <?= ($b['status'] === 'Confirmed') ? 'selected' : '' ?>>Confirmed</option>
                                                <option value="Completed" <?= ($b['status'] === 'Completed') ? 'selected' : '' ?>>Completed</option>
                                                <option value="Cancelled" <?= ($b['status'] === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <a href="<?= generate_admin_chat_guest_url($b['guest_phone'], $b['booking_code'], $b['guest_name']) ?>" target="_blank" class="btn-sm btn-admin-wa" title="Hubungi Tamu">
                                            <i class="bi bi-whatsapp"></i> Chat WA
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

</body>
</html>
