<?php
require_once __DIR__ . '/core/config.php';
require_once __DIR__ . '/core/database.php';
require_once __DIR__ . '/core/helpers.php';

$pdo = get_db_connection();

$code = trim($_GET['code'] ?? '');
if (empty($code)) {
    header('Location: ' . BASE_URL . '/reservation.php');
    exit;
}

// Fetch Booking with Glamping details
$stmt = $pdo->prepare("SELECT b.*, g.name as glamping_name, g.image as glamping_image, g.bed_type 
    FROM bookings b 
    LEFT JOIN glamping_types g ON b.glamping_id = g.id 
    WHERE b.booking_code = ? LIMIT 1");
$stmt->execute([$code]);
$booking = $stmt->fetch();

if (!$booking) {
    die('Pemesanan dengan kode tersebut tidak ditemukan. Silakan lakukan reservasi kembali.');
}

$siteName = get_setting('site_name', APP_NAME);
$adminPhone = get_setting('whatsapp_number', DEFAULT_ADMIN_PHONE);
$bankName = get_setting('bank_name', 'BCA');
$bankAccount = get_setting('bank_account', '827-091-2384');
$bankHolder = get_setting('bank_holder', 'Java in Paradise Official');
$qrisImage = get_setting('qris_image', 'assets/images/qris_sample.svg');

// Generate the WhatsApp confirmation URL
$waUrl = generate_whatsapp_booking_url($booking, $adminPhone);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran &amp; Konfirmasi #<?= e($booking['booking_code']) ?> - <?= e($siteName) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
    <style>
        @media print {
            .no-print, .topbar, .site-footer, .btn-whatsapp, .btn-print {
                display: none !important;
            }
            .payment-card {
                box-shadow: none !important;
                border: 1px solid #ccc !important;
            }
        }
    </style>
</head>
<body style="background: var(--color-earth-sand);">

    <!-- Topbar -->
    <div class="topbar no-print">
        <div class="container topbar-content">
            <div>
                <a href="<?= BASE_URL ?>/" style="color: var(--color-gold-light); font-weight: 600;">
                    <i class="bi bi-house-door"></i> Kembali ke Beranda
                </a>
            </div>
            <div>
                <span style="color: #25d366;"><i class="bi bi-whatsapp"></i> Bantuan CS Admin: +<?= e($adminPhone) ?></span>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container" style="padding: 50px 20px 90px 20px;">
        
        <div class="payment-card">
            
            <!-- Header Status -->
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eae5db; padding-bottom: 24px; margin-bottom: 28px; flex-wrap: wrap; gap: 15px;">
                <div>
                    <div style="font-size: 0.82rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 1.5px;">Kode Reservasi</div>
                    <div style="font-size: 1.7rem; font-weight: 900; color: var(--color-forest-dark); font-family: monospace;">
                        #<?= e($booking['booking_code']) ?>
                    </div>
                </div>
                <div>
                    <?php if ($booking['status'] === 'Confirmed'): ?>
                        <span class="payment-status-badge badge-confirmed">
                            <i class="bi bi-check-circle-fill"></i> Pembayaran Terkonfirmasi
                        </span>
                    <?php else: ?>
                        <span class="payment-status-badge badge-pending">
                            <i class="bi bi-hourglass-split"></i> Menunggu Konfirmasi QRIS
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Booking Highlights -->
            <div style="background: #faf9f6; border-radius: 16px; padding: 22px; border: 1px solid #e8e3d8; margin-bottom: 30px;">
                <h3 style="font-size: 1.2rem; margin-bottom: 16px; color: var(--color-forest-dark);">
                    <i class="bi bi-file-earmark-person text-gold"></i> Ringkasan Pemesanan
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                    <div>
                        <div style="font-size: 0.78rem; color: var(--color-text-muted); font-weight: 700; text-transform: uppercase;">Nama Tamu</div>
                        <div style="font-weight: 700; color: var(--color-text-dark);"><?= e($booking['guest_name']) ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.78rem; color: var(--color-text-muted); font-weight: 700; text-transform: uppercase;">Kontak WhatsApp</div>
                        <div style="font-weight: 700; color: var(--color-text-dark);"><?= e($booking['guest_phone']) ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.78rem; color: var(--color-text-muted); font-weight: 700; text-transform: uppercase;">Unit Glamping</div>
                        <div style="font-weight: 700; color: var(--color-forest-primary);"><?= e($booking['glamping_name']) ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.78rem; color: var(--color-text-muted); font-weight: 700; text-transform: uppercase;">Jadwal Menginap</div>
                        <div style="font-weight: 700; color: var(--color-text-dark);">
                            <?= format_date_id($booking['check_in']) ?> - <?= format_date_id($booking['check_out']) ?> (<?= $booking['total_nights'] ?> Malam)
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 0.78rem; color: var(--color-text-muted); font-weight: 700; text-transform: uppercase;">Jumlah Tamu</div>
                        <div style="font-weight: 700; color: var(--color-text-dark);"><?= $booking['total_guests'] ?> Orang</div>
                    </div>
                    <?php if (!empty($booking['extra_package_name'])): ?>
                    <div>
                        <div style="font-size: 0.78rem; color: var(--color-text-muted); font-weight: 700; text-transform: uppercase;">Paket Tambahan</div>
                        <div style="font-weight: 700; color: var(--color-gold-deep);"><?= e($booking['extra_package_name']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Grand Total Alert Box -->
            <div style="background: linear-gradient(135deg, var(--color-forest-primary), var(--color-forest-dark)); color: #ffffff; border-radius: 18px; padding: 24px 28px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 35px; flex-wrap: wrap; gap: 15px;">
                <div>
                    <div style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1.5px; color: var(--color-gold-light);">Total Pembayaran QRIS</div>
                    <div style="font-size: 2.2rem; font-weight: 900; color: #ffffff; font-family: monospace;">
                        <?= format_rupiah($booking['grand_total']) ?>
                    </div>
                    <div style="font-size: 0.8rem; color: #b7cebf;">
                        *Sudah termasuk kode verifikasi unik: <strong><?= $booking['unique_code'] ?></strong>
                    </div>
                </div>
                <div>
                    <button onclick="copyText('<?= $booking['grand_total'] ?>', 'Nominal tepat berhasil disalin!')" class="btn btn-outline-white" style="font-size: 0.88rem; padding: 8px 18px;">
                        <i class="bi bi-clipboard"></i> Salin Nominal Pas
                    </button>
                </div>
            </div>

            <!-- QRIS Payment Details Grid -->
            <div class="qris-display-grid">
                <!-- QR Code Box -->
                <div class="qris-img-container">
                    <div style="font-weight: 800; font-size: 0.95rem; color: var(--color-forest-dark); margin-bottom: 12px;">
                        SCAN UNTUK BAYAR (QRIS)
                    </div>
                    <img src="<?= BASE_URL ?>/<?= e($qrisImage) ?>" alt="QRIS Code Java in Paradise">
                    <div style="font-size: 0.78rem; color: var(--color-text-muted); margin-top: 12px;">
                        Mendukung GoPay, OVO, Dana, ShopeePay, LinkAja, BCA, Mandiri, BRI &amp; Semua Mobile Banking
                    </div>
                </div>

                <!-- Step-by-step Instructions -->
                <div>
                    <h4 style="font-size: 1.15rem; margin-bottom: 18px; color: var(--color-forest-dark);">
                        <i class="bi bi-phone text-gold"></i> Cara Mudah Membayar:
                    </h4>
                    <ol class="payment-steps">
                        <li>Buka aplikasi m-Banking (BCA, Mandiri, BRI, dll) atau E-Wallet (GoPay, OVO, Dana, ShopeePay) favorit Anda.</li>
                        <li>Pilih menu <strong>Bayar / Scan QRIS</strong> di aplikasi ponsel Anda.</li>
                        <li>Arahkan kamera ponsel Anda ke kode QRIS di samping.</li>
                        <li>Masukkan atau pastikan nominal pembayaran tepat: <strong style="color: var(--color-forest-primary);"><?= format_rupiah($booking['grand_total']) ?></strong>.</li>
                        <li>Selesaikan transaksi dan <strong>simpan bukti / struk pembayaran</strong> Anda (tangkapan layar / screenshot).</li>
                        <li>Klik tombol konfirmasi WhatsApp di bawah untuk verifikasi instan.</li>
                    </ol>

                    <div style="background: #fdfaf2; border: 1px solid #f1e0b5; border-radius: 12px; padding: 14px; margin-top: 20px; font-size: 0.85rem; color: #854d0e;">
                        <strong><i class="bi bi-bank"></i> Alternatif Transfer Manual:</strong><br>
                        <?= e($bankName) ?>: <strong><?= e($bankAccount) ?></strong> a/n <?= e($bankHolder) ?>
                    </div>
                </div>
            </div>

            <!-- Prominent WhatsApp Confirmation Button (Core Requirement) -->
            <div style="text-align: center; margin-top: 40px; padding-top: 30px; border-top: 2px dashed #e2ddd4;" class="no-print">
                <p style="font-size: 1rem; color: var(--color-forest-dark); font-weight: 600; margin-bottom: 16px;">
                    Sudah melakukan pembayaran QRIS? Klik tombol di bawah ini untuk konfirmasi otomatis langsung ke WhatsApp Admin:
                </p>
                <a href="<?= $waUrl ?>" target="_blank" class="btn btn-whatsapp" style="font-size: 1.15rem; padding: 16px 36px; border-radius: 50px;">
                    <i class="bi bi-whatsapp" style="font-size: 1.4rem;"></i> Konfirmasi Pembayaran via WhatsApp
                </a>
                <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-top: 10px;">
                    *Pesan konfirmasi otomatis telah disiapkan. Anda cukup melampirkan screenshot bukti transfer.
                </div>
            </div>

            <!-- Print / Download Button -->
            <div style="display: flex; justify-content: center; gap: 14px; margin-top: 30px;" class="no-print">
                <button onclick="window.print()" class="btn btn-outline-white btn-print" style="color: var(--color-forest-dark); border-color: #d1cbc0;">
                    <i class="bi bi-printer"></i> Cetak Bukti Reservasi
                </button>
                <a href="<?= BASE_URL ?>/" class="btn btn-outline-white" style="color: var(--color-forest-dark); border-color: #d1cbc0;">
                    <i class="bi bi-house"></i> Kembali ke Beranda
                </a>
            </div>

        </div>

    </div>

    <!-- Footer -->
    <footer class="site-footer no-print">
        <div class="container" style="text-align: center;">
            <p>&copy; <?= date('Y') ?> <?= e($siteName) ?>. Sistem Pembayaran QRIS &amp; WhatsApp Resmi.</p>
        </div>
    </footer>

    <!-- Interactive JS -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
