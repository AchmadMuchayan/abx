<?php
require_once __DIR__ . '/core/config.php';
require_once __DIR__ . '/core/database.php';
require_once __DIR__ . '/core/helpers.php';

$pdo = get_db_connection();
$errors = [];

// Pre-selected parameters from GET
$preselectedUnit = isset($_GET['unit_id']) ? (int)$_GET['unit_id'] : 0;
$defaultCheckIn = isset($_GET['check_in']) && strtotime($_GET['check_in']) >= strtotime(date('Y-m-d')) ? $_GET['check_in'] : date('Y-m-d');
$defaultCheckOut = isset($_GET['check_out']) && strtotime($_GET['check_out']) > strtotime($defaultCheckIn) ? $_GET['check_out'] : date('Y-m-d', strtotime('+1 day'));
$defaultGuests = isset($_GET['guests']) ? (int)$_GET['guests'] : 2;

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        $errors[] = 'Validasi keamanan (CSRF Token) gagal atau sesi Anda telah kedaluwarsa. Silakan muat ulang halaman.';
    }

    $guestName = trim($_POST['guest_name'] ?? '');
    $guestPhone = trim($_POST['guest_phone'] ?? '');
    $guestEmail = trim($_POST['guest_email'] ?? '');
    $glampingId = (int)($_POST['glamping_id'] ?? 0);
    $checkIn = $_POST['check_in'] ?? '';
    $checkOut = $_POST['check_out'] ?? '';
    $totalGuests = (int)($_POST['total_guests'] ?? 2);
    $extraPackageChoice = $_POST['extra_package'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    // Validation
    if (empty($guestName)) {
        $errors[] = 'Nama lengkap pemesan wajib diisi.';
    }
    if (empty($guestPhone) || strlen($guestPhone) < 8) {
        $errors[] = 'Nomor WhatsApp valid wajib diisi untuk pengiriman konfirmasi tiket.';
    }
    if (empty($guestEmail) || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Alamat email yang valid wajib diisi.';
    }

    // Verify Glamping Unit
    $stmtUnit = $pdo->prepare("SELECT * FROM glamping_types WHERE id = ? AND is_available = 1");
    $stmtUnit->execute([$glampingId]);
    $unit = $stmtUnit->fetch();
    if (!$unit) {
        $errors[] = 'Silakan pilih tipe glamping yang tersedia.';
    }

    // Validate Dates
    $timeIn = strtotime($checkIn);
    $timeOut = strtotime($checkOut);
    $today = strtotime(date('Y-m-d'));

    if (!$timeIn || $timeIn < $today) {
        $errors[] = 'Tanggal check-in minimal adalah hari ini.';
    }
    if (!$timeOut || $timeOut <= $timeIn) {
        $errors[] = 'Tanggal check-out harus setelah tanggal check-in.';
    }

    if (empty($errors)) {
        $nights = ceil(($timeOut - $timeIn) / 86400);
        if ($nights < 1) $nights = 1;

        $subtotal = $unit['price_per_night'] * $nights;

        // Calculate Extra Packages
        $extraPrice = 0;
        $extraName = null;
        if ($extraPackageChoice === 'edutour_all') {
            $extraPrice = 75000 * $totalGuests;
            $extraName = "Paket Edukasi Alam Lengkap ({$totalGuests} Pax)";
        } elseif ($extraPackageChoice === 'bbq_night') {
            $extraPrice = 135000;
            $extraName = "Paket BBQ & Api Unggun Spesial Rimba";
        } elseif ($extraPackageChoice === 'cafe_voucher') {
            $extraPrice = 100000;
            $extraName = "Voucher Kuliner Cafe Rimba Rp 100.000";
        }

        // Generate 3-digit unique code for easy payment identification
        $uniqueCode = rand(101, 899);
        $grandTotal = $subtotal + $extraPrice + $uniqueCode;

        // Generate Booking Code: JIP-YYMMDD-XXXX
        $bookingCode = 'JIP-' . date('ymd') . '-' . rand(1000, 9999);

        // Save to Database
        $stmtInsert = $pdo->prepare("INSERT INTO bookings (
            booking_code, guest_name, guest_phone, guest_email, glamping_id,
            check_in, check_out, total_guests, total_nights, subtotal,
            extra_package, extra_package_name, unique_code, grand_total, status, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)");

        $stmtInsert->execute([
            $bookingCode, $guestName, $guestPhone, $guestEmail, $glampingId,
            $checkIn, $checkOut, $totalGuests, $nights, $subtotal,
            $extraPrice, $extraName, $uniqueCode, $grandTotal, $notes
        ]);

        // Redirect to summary & QRIS payment page
        header("Location: " . BASE_URL . "/booking-summary.php?code=" . urlencode($bookingCode));
        exit;
    }
}

// Fetch active glamping units
$glampingUnits = $pdo->query("SELECT * FROM glamping_types WHERE is_available = 1 ORDER BY price_per_night ASC")->fetchAll();
if (empty($preselectedUnit) && !empty($glampingUnits)) {
    $preselectedUnit = $glampingUnits[0]['id'];
}

$siteName = get_setting('site_name', APP_NAME);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservasi Glamping &amp; Tiket - <?= e($siteName) ?></title>
    <meta name="description" content="Formulir pemesanan glamping resmi Java in Paradise. Pembayaran QRIS instan dan konfirmasi langsung ke admin WhatsApp.">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>

    <!-- Simple Topbar -->
    <div class="topbar">
        <div class="container topbar-content">
            <div>
                <a href="<?= BASE_URL ?>/" style="color: var(--color-gold-light); font-weight: 600;">
                    <i class="bi bi-arrow-left"></i> Kembali ke Beranda Utama
                </a>
            </div>
            <div>
                <span><i class="bi bi-shield-check text-gold"></i> Reservasi Aman &amp; Terverifikasi</span>
            </div>
        </div>
    </div>

    <!-- Page Header -->
    <header class="reservation-page-header">
        <div class="container">
            <div class="section-tag" style="background: rgba(212, 175, 55, 0.2); color: var(--color-gold-light);">Langkah 1 dari 2</div>
            <h1>Reservasi Glamping &amp; Wisata</h1>
            <p style="color: var(--color-text-dim); max-width: 600px; margin: 0 auto;">
                Pilih tipe glamping favorit Anda, tentukan tanggal menginap, dan lengkapi rincian pemesanan. Pembayaran menggunakan QRIS Nasional.
            </p>
        </div>
    </header>

    <!-- Reservation Container -->
    <div class="container reservation-container">

        <?php if (!empty($errors)): ?>
        <div style="background: #fee2e2; border: 1px solid #f87171; color: #991b1b; padding: 18px 24px; border-radius: 14px; margin-bottom: 30px;">
            <div style="font-weight: 700; margin-bottom: 6px;"><i class="bi bi-exclamation-triangle-fill"></i> Perhatian:</div>
            <ul style="padding-left: 20px;">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form id="reservationForm" action="<?= BASE_URL ?>/reservation.php" method="POST">
            <?= csrf_field() ?>

            <div class="booking-layout">
                <!-- Left Column: Form Controls -->
                <div class="booking-form-box">
                    
                    <!-- 1. Unit Selection -->
                    <div class="booking-form-section">
                        <h2 class="form-sec-title">
                            <i class="bi bi-house-heart"></i> 1. Pilih Tipe Glamping
                        </h2>
                        
                        <div class="unit-radio-grid">
                            <?php foreach ($glampingUnits as $unit): ?>
                            <label class="unit-radio-item <?= ($unit['id'] == $preselectedUnit) ? 'selected' : '' ?>">
                                <input type="radio" name="glamping_id" value="<?= $unit['id'] ?>" 
                                       data-name="<?= e($unit['name']) ?>" 
                                       data-price="<?= $unit['price_per_night'] ?>"
                                       <?= ($unit['id'] == $preselectedUnit) ? 'checked' : '' ?>>
                                <img src="<?= BASE_URL ?>/<?= e($unit['image'] ?: 'assets/images/hero_glamping.jpg') ?>" class="unit-radio-thumb" alt="<?= e($unit['name']) ?>">
                                <div class="unit-radio-content">
                                    <div class="unit-radio-title"><?= e($unit['name']) ?></div>
                                    <div class="unit-radio-meta">
                                        <i class="bi bi-people"></i> Kapasitas <?= $unit['capacity'] ?> Orang • <i class="bi bi-moon"></i> <?= e($unit['bed_type']) ?>
                                    </div>
                                    <div class="unit-radio-price"><?= format_rupiah($unit['price_per_night']) ?> <span style="font-size: 0.78rem; font-weight: normal; color: var(--color-text-muted);">/ malam</span></div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 2. Stay Dates & Guests -->
                    <div class="booking-form-section">
                        <h2 class="form-sec-title">
                            <i class="bi bi-calendar2-week"></i> 2. Tanggal &amp; Tamu
                        </h2>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="check_in"><i class="bi bi-calendar-check"></i> Tanggal Check-In</label>
                                <input type="date" id="check_in" name="check_in" class="form-control" 
                                       value="<?= e($defaultCheckIn) ?>" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="check_out"><i class="bi bi-calendar-x"></i> Tanggal Check-Out</label>
                                <input type="date" id="check_out" name="check_out" class="form-control" 
                                       value="<?= e($defaultCheckOut) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="total_guests"><i class="bi bi-people"></i> Jumlah Tamu</label>
                            <select id="total_guests" name="total_guests" class="form-control">
                                <option value="1" <?= ($defaultGuests == 1) ? 'selected' : '' ?>>1 Orang</option>
                                <option value="2" <?= ($defaultGuests == 2) ? 'selected' : '' ?>>2 Orang Dewasa</option>
                                <option value="3" <?= ($defaultGuests == 3) ? 'selected' : '' ?>>3 Orang Dewasa</option>
                                <option value="4" <?= ($defaultGuests == 4) ? 'selected' : '' ?>>4 Orang Dewasa</option>
                                <option value="5" <?= ($defaultGuests == 5) ? 'selected' : '' ?>>5 Orang</option>
                                <option value="6" <?= ($defaultGuests == 6) ? 'selected' : '' ?>>6 Orang (Keluarga)</option>
                            </select>
                        </div>
                    </div>

                    <!-- 3. Optional Experience Add-on -->
                    <div class="booking-form-section">
                        <h2 class="form-sec-title">
                            <i class="bi bi-stars"></i> 3. Paket Tambahan (Opsional)
                        </h2>
                        <div class="form-group">
                            <label for="extra_package">Pilih Kegiatan Tambahan / F&amp;B</label>
                            <select id="extra_package" name="extra_package" class="form-control">
                                <option value="" data-price="0">-- Tanpa Paket Tambahan --</option>
                                <option value="edutour_all" data-price="150000">Paket Edukasi Lengkap (Tur Kebun Herbal + Workshop Kopi) - Rp 75.000 / pax</option>
                                <option value="bbq_night" data-price="135000">Paket Romantic Bonfire &amp; BBQ Malam Rimba - Rp 135.000 / paket</option>
                                <option value="cafe_voucher" data-price="100000">Voucher Kuliner Cafe Rimba - Rp 100.000</option>
                            </select>
                        </div>
                    </div>

                    <!-- 4. Guest Details -->
                    <div class="booking-form-section">
                        <h2 class="form-sec-title">
                            <i class="bi bi-person-lines-fill"></i> 4. Informasi Pemesan
                        </h2>

                        <div class="form-group">
                            <label for="guest_name"><i class="bi bi-person"></i> Nama Lengkap (Sesuai KTP / Paspor) *</label>
                            <input type="text" id="guest_name" name="guest_name" class="form-control" placeholder="Contoh: Budi Pratama" required>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="guest_phone"><i class="bi bi-whatsapp" style="color: #25d366;"></i> Nomor WhatsApp Aktif *</label>
                                <input type="tel" id="guest_phone" name="guest_phone" class="form-control" placeholder="Contoh: 081234567890" required>
                                <small style="color: var(--color-text-muted); font-size: 0.78rem;">Konfirmasi tiket dan barcode QRIS akan dikirim ke nomor ini.</small>
                            </div>
                            <div class="form-group">
                                <label for="guest_email"><i class="bi bi-envelope"></i> Alamat Email *</label>
                                <input type="email" id="guest_email" name="guest_email" class="form-control" placeholder="budi@example.com" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="notes"><i class="bi bi-chat-text"></i> Catatan Khusus (Opsional)</label>
                            <textarea id="notes" name="notes" rows="3" class="form-control" placeholder="Permintaan khusus ranjang, jam kedatangan, atau alergi makanan..."></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold" style="width: 100%; padding: 16px; font-size: 1.1rem;">
                        <i class="bi bi-lock-fill"></i> Lanjutkan ke Pembayaran QRIS <i class="bi bi-arrow-right"></i>
                    </button>
                    <p style="text-align: center; margin-top: 14px; font-size: 0.82rem; color: var(--color-text-muted);">
                        <i class="bi bi-shield-check" style="color: #15803d;"></i> Data Anda dilindungi dengan enkripsi aman. Tidak ada biaya tersembunyi.
                    </p>
                </div>

                <!-- Right Column: Sticky Live Summary -->
                <aside>
                    <div class="booking-summary-sticky">
                        <h3 class="summary-title">
                            <i class="bi bi-receipt text-gold"></i> Rincian Reservasi
                        </h3>

                        <div class="summary-row">
                            <span>Unit Glamping:</span>
                            <strong id="sum_unit_name" style="color: var(--color-forest-dark);">Geodome Suite</strong>
                        </div>
                        <div class="summary-row">
                            <span>Durasi Menginap:</span>
                            <span id="sum_nights">1 Malam</span>
                        </div>
                        <div class="summary-row">
                            <span>Tarif Per Malam:</span>
                            <span id="sum_rate">Rp 850.000 / malam</span>
                        </div>
                        <div class="summary-row">
                            <span>Subtotal Glamping:</span>
                            <span id="sum_subtotal">Rp 850.000</span>
                        </div>
                        <div class="summary-row" id="sum_package_row" style="display: none;">
                            <span>Paket Tambahan:</span>
                            <span id="sum_package">Rp 0</span>
                        </div>
                        <div class="summary-row">
                            <span>Kode Unik Verifikasi:</span>
                            <span style="color: #b45309; font-weight: 600;">+ Termasuk di Tagihan</span>
                        </div>

                        <div class="summary-row total">
                            <span>Total Estimasi:</span>
                            <span class="total-amount" id="sum_grand_total">Rp 850.000</span>
                        </div>

                        <div style="margin-top: 24px; padding: 16px; background: var(--color-earth-sand); border-radius: 14px; font-size: 0.84rem; color: var(--color-text-muted); border: 1px solid #e0dbcf;">
                            <div style="font-weight: 700; color: var(--color-forest-dark); margin-bottom: 6px;">
                                <i class="bi bi-info-circle-fill text-gold"></i> Keuntungan Pemesanan Langsung:
                            </div>
                            <ul style="padding-left: 18px; line-height: 1.5;">
                                <li>Gratis Sarapan Pagi di Cafe Alam</li>
                                <li>Akses Bebas Jalur Wisata Edukasi Hutan</li>
                                <li>Konfirmasi Pembayaran QRIS Otomatis &amp; WA Instan</li>
                            </ul>
                        </div>
                    </div>
                </aside>
            </div>
        </form>

    </div>

    <!-- Scripts -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
