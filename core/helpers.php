<?php
/**
 * Java in Paradise - Utility & Helper Functions
 * Includes WhatsApp Deep Linking, Formatting & Secure File Uploads
 */

require_once __DIR__ . '/database.php';

function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

function format_rupiah($amount) {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function format_date_id($dateStr) {
    if (empty($dateStr)) return '-';
    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime($dateStr);
    $day = date('d', $timestamp);
    $month = $months[(int)date('m', $timestamp)];
    $year = date('Y', $timestamp);
    return "$day $month $year";
}

function get_setting($key, $default = '') {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function update_setting($key, $value) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    return $stmt->execute([$key, $value]);
}

/**
 * Generate Direct WhatsApp Link for Payment Confirmation
 */
function generate_whatsapp_booking_url($booking, $adminPhone = null) {
    if (!$adminPhone) {
        $adminPhone = get_setting('whatsapp_number', DEFAULT_ADMIN_PHONE);
    }
    // Normalize phone number (e.g. 0812... -> 62812...)
    $phone = preg_replace('/[^0-9]/', '', $adminPhone);
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }

    $text = "Halo Tim Admin *Java in Paradise* 🌿,\n\n";
    $text .= "Saya ingin mengonfirmasi pembayaran reservasi glamping dengan rincian berikut:\n\n";
    $text .= "🔖 *Kode Booking*: #" . $booking['booking_code'] . "\n";
    $text .= "👤 *Nama Tamu*: " . $booking['guest_name'] . "\n";
    $text .= "🏕️ *Unit Glamping*: " . ($booking['glamping_name'] ?? 'Glamping Java in Paradise') . "\n";
    $text .= "📅 *Check-In*: " . format_date_id($booking['check_in']) . "\n";
    $text .= "📅 *Check-Out*: " . format_date_id($booking['check_out']) . " (" . $booking['total_nights'] . " Malam)\n";
    $text .= "👥 *Jumlah Tamu*: " . $booking['total_guests'] . " Orang\n";
    if (!empty($booking['extra_package_name'])) {
        $text .= "✨ *Paket Tambahan*: " . $booking['extra_package_name'] . "\n";
    }
    $text .= "💳 *Total Tagihan QRIS*: *" . format_rupiah($booking['grand_total']) . "*\n";
    $text .= "📱 *Metode Pembayaran*: QRIS (Semua E-Wallet & Mobile Banking)\n\n";
    $text .= "Berikut ini saya lampirkan *Bukti Tangkapan Layar / Struk QRIS* pembayaran saya. Mohon segera diverifikasi.\n\n";
    $text .= "Terima kasih banyak! 🙏";

    return 'https://api.whatsapp.com/send?phone=' . $phone . '&text=' . rawurlencode($text);
}

/**
 * Generate Direct WhatsApp Link for Admin to chat Guest
 */
function generate_admin_chat_guest_url($guestPhone, $bookingCode, $guestName) {
    $phone = preg_replace('/[^0-9]/', '', $guestPhone);
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }
    $text = "Halo Kak " . $guestName . ",\nKami dari Tim *Java in Paradise* terkait reservasi Glamping Anda dengan kode *" . $bookingCode . "*...";
    return 'https://api.whatsapp.com/send?phone=' . $phone . '&text=' . rawurlencode($text);
}

/**
 * Secure File Upload Handler
 */
function handle_secure_upload($fileArray, $targetDir = 'uploads') {
    if (!isset($fileArray) || $fileArray['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Tidak ada file yang diunggah atau terjadi kesalahan upload.'];
    }

    // Limit size to 30MB for video or photo
    if ($fileArray['size'] > 30 * 1024 * 1024) {
        return ['success' => false, 'error' => 'Ukuran file melebihi batas maksimum 30MB.'];
    }

    // Validate MIME type with finfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($fileArray['tmp_name']);

    $allowedMimes = [
        'image/jpeg' => ['ext' => 'jpg', 'type' => 'image'],
        'image/png' => ['ext' => 'png', 'type' => 'image'],
        'image/webp' => ['ext' => 'webp', 'type' => 'image'],
        'video/mp4' => ['ext' => 'mp4', 'type' => 'video'],
        'video/webm' => ['ext' => 'webm', 'type' => 'video'],
        'video/quicktime' => ['ext' => 'mov', 'type' => 'video']
    ];

    if (!array_key_exists($mimeType, $allowedMimes)) {
        return ['success' => false, 'error' => 'Format file tidak valid. Hanya JPG, PNG, WEBP, MP4, dan WEBM yang diizinkan.'];
    }

    $ext = $allowedMimes[$mimeType]['ext'];
    $mediaType = $allowedMimes[$mimeType]['type'];
    $randomName = 'jip_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
    
    $fullTargetDir = dirname(__DIR__) . '/' . trim($targetDir, '/');
    if (!is_dir($fullTargetDir)) {
        mkdir($fullTargetDir, 0755, true);
    }

    $destination = $fullTargetDir . '/' . $randomName;
    if (move_uploaded_file($fileArray['tmp_name'], $destination)) {
        return [
            'success' => true,
            'file_path' => $targetDir . '/' . $randomName,
            'file_name' => $randomName,
            'media_type' => $mediaType
        ];
    }

    return ['success' => false, 'error' => 'Gagal menyimpan file ke server.'];
}
