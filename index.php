<?php
require_once __DIR__ . '/core/config.php';
require_once __DIR__ . '/core/database.php';
require_once __DIR__ . '/core/helpers.php';

$pdo = get_db_connection();

// Fetch active glamping units with their facilities
$stmtUnits = $pdo->query("SELECT * FROM glamping_types WHERE is_available = 1 ORDER BY price_per_night ASC");
$glampingUnits = $stmtUnits->fetchAll();

// Fetch facilities for each unit
foreach ($glampingUnits as &$unit) {
    $stmtFac = $pdo->prepare("SELECT f.name, f.icon FROM facilities f 
        JOIN glamping_facilities gf ON f.id = gf.facility_id 
        WHERE gf.glamping_id = ? LIMIT 5");
    $stmtFac->execute([$unit['id']]);
    $unit['facilities'] = $stmtFac->fetchAll();
}
unset($unit);

// Fetch popular cafe items
$stmtCafe = $pdo->query("SELECT * FROM cafe_items ORDER BY is_popular DESC, id ASC LIMIT 6");
$cafeItems = $stmtCafe->fetchAll();

// Fetch 9:16 vertical gallery items
$stmtGallery = $pdo->query("SELECT * FROM gallery_items ORDER BY sort_order ASC, id DESC LIMIT 12");
$galleryItems = $stmtGallery->fetchAll();

// Fetch site settings
$siteName = get_setting('site_name', APP_NAME);
$siteTagline = get_setting('site_tagline', APP_TAGLINE);
$adminPhone = get_setting('whatsapp_number', DEFAULT_ADMIN_PHONE);
$heroTitle = get_setting('hero_title', 'Harmoni Alam, Kenyamanan Glamping Mewah & Nuansa Cafe Rimba');
$heroSubtitle = get_setting('hero_subtitle', 'Rasakan pengalaman edu-tourisme autentik di tengah sejuknya perbukitan pinus dengan kenyamanan glamping kelas dunia dan aroma kopi istimewa.');
$address = get_setting('address', 'Kawasan Wisata Lereng Pinus, Jawa Barat');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($siteName) ?> - <?= e($siteTagline) ?></title>
    <meta name="description" content="Destinasi edu-tourisme, eco-luxury glamping, dan cafe alam di Jawa Barat. Reservasi glamping online dengan pembayaran QRIS instan dan konfirmasi WhatsApp.">
    
    <!-- Design System Stylesheet -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>

    <!-- Topbar Contact & Info -->
    <div class="topbar">
        <div class="container topbar-content">
            <div class="topbar-left">
                <span><i class="bi bi-geo-alt-fill text-gold"></i> <?= e($address) ?></span>
                <span><i class="bi bi-clock-fill text-gold"></i> Buka Setiap Hari: 07.00 - 22.00 WIB</span>
            </div>
            <div class="topbar-right">
                <a href="https://api.whatsapp.com/send?phone=<?= preg_replace('/[^0-9]/', '', $adminPhone) ?>&text=Halo%20Admin%20Java%20in%20Paradise" target="_blank" style="color: #25d366; font-weight: 600;">
                    <i class="bi bi-whatsapp"></i> Chat WhatsApp: +<?= e($adminPhone) ?>
                </a>
                <a href="<?= BASE_URL ?>/admin/login.php" style="color: var(--color-gold-light); font-size: 0.78rem;">
                    <i class="bi bi-shield-lock"></i> Portal Admin
                </a>
            </div>
        </div>
    </div>

    <!-- Floating Navigation Bar -->
    <nav class="site-navbar">
        <div class="container nav-container">
            <a href="<?= BASE_URL ?>/" class="site-brand">
                <div class="brand-icon">
                    <i class="bi bi-tree-fill"></i>
                </div>
                <div>
                    <div class="brand-title">JAVA IN PARADISE</div>
                    <div class="brand-subtitle">Edu-Tourisme &amp; Glamping</div>
                </div>
            </a>

            <ul class="nav-menu">
                <li><a href="<?= BASE_URL ?>/" class="nav-link active">Beranda</a></li>
                <li><a href="#glamping" class="nav-link">Pilihan Glamping</a></li>
                <li><a href="#cafe" class="nav-link">Cafe Rimba</a></li>
                <li><a href="#edutour" class="nav-link">Edu-Tourisme</a></li>
                <li><a href="#facilities" class="nav-link">Fasilitas</a></li>
                <li><a href="#gallery" class="nav-link" style="color: var(--color-gold-light); font-weight: 700;"><i class="bi bi-camera-reels"></i> Galeri Rimba (9:16)</a></li>
            </ul>

            <div class="nav-cta">
                <a href="<?= BASE_URL ?>/reservation.php" class="btn btn-gold">
                    <i class="bi bi-calendar2-check"></i> Reservasi Glamping
                </a>
                <button class="nav-toggle" aria-label="Buka Menu">
                    <i class="bi bi-list"></i>
                </button>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero-section">
        <div class="hero-overlay"></div>
        <div class="container hero-content">
            <div class="hero-tag">
                <i class="bi bi-stars"></i> Eco-Luxury Nature Destination
            </div>
            <h1 class="hero-title">
                Harmoni Alam, Glamping Mewah &amp; <span>Cafe Rimba</span>
            </h1>
            <p class="hero-desc">
                <?= e($heroSubtitle) ?> Nikmati kemudahan reservasi langsung dengan pembayaran QRIS dan konfirmasi instan WhatsApp.
            </p>
            <div class="hero-buttons">
                <a href="<?= BASE_URL ?>/reservation.php" class="btn btn-gold" style="font-size: 1.05rem; padding: 14px 32px;">
                    <i class="bi bi-qr-code-scan"></i> Pesan Sekarang (QRIS &amp; WA)
                </a>
                <a href="#glamping" class="btn btn-outline-white" style="font-size: 1.05rem; padding: 14px 30px;">
                    <i class="bi bi-compass"></i> Lihat Tipe Glamping
                </a>
            </div>
        </div>
    </header>

    <!-- Quick Booking Bar -->
    <div class="container quick-booking-bar">
        <form action="<?= BASE_URL ?>/reservation.php" method="GET" class="booking-strip-card">
            <div class="strip-field">
                <label><i class="bi bi-house-door text-gold"></i> Tipe Glamping</label>
                <select name="unit_id">
                    <option value="">Semua Tipe Glamping</option>
                    <?php foreach ($glampingUnits as $unit): ?>
                        <option value="<?= $unit['id'] ?>"><?= e($unit['name']) ?> (<?= format_rupiah($unit['price_per_night']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="strip-field">
                <label><i class="bi bi-calendar-event text-gold"></i> Check-In</label>
                <input type="date" name="check_in" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="strip-field">
                <label><i class="bi bi-calendar-check text-gold"></i> Check-Out</label>
                <input type="date" name="check_out" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div>
            <div class="strip-field">
                <label><i class="bi bi-people text-gold"></i> Jumlah Tamu</label>
                <select name="guests">
                    <option value="2">2 Orang Dewasa</option>
                    <option value="3">3 Orang Dewasa</option>
                    <option value="4">4 Orang Dewasa</option>
                    <option value="6">Keluarga (5-6 Orang)</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-forest" style="width: 100%; height: 48px;">
                    <i class="bi bi-search"></i> Cek &amp; Pesan
                </button>
            </div>
        </form>
    </div>

    <!-- Edu-Tourism Highlights Section -->
    <section id="edutour" class="edu-section">
        <div class="container">
            <div class="section-header">
                <div class="section-tag"><i class="bi bi-flower1"></i> Edu-Tourisme Unggulan</div>
                <h2 class="section-title">Wisata Edukasi Ramah Lingkungan</h2>
                <p class="section-subtitle">
                    Java in Paradise memadukan keasrian alam pegunungan dengan kegiatan edukasi botani, konservasi pinus, dan kearifan lokal Nusantara.
                </p>
            </div>

            <div class="edu-grid">
                <div class="edu-card">
                    <div class="edu-icon-wrap">
                        <i class="bi bi-tree"></i>
                    </div>
                    <h3>Konservasi Hutan Pinus</h3>
                    <p>Mempelajari ekosistem hutan pinus, pemanfaatan getah secara berkelanjutan, dan penanaman bibit pohon untuk masa depan bumi yang hijau.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon-wrap">
                        <i class="bi bi-cup-hot"></i>
                    </div>
                    <h3>Workshop Kopi Rimba</h3>
                    <p>Dari biji ke cangkir (seed to cup): Pelajari proses roasting tradisional, metode seduh manual (*manual brew*), dan cita rasa kopi arabika lereng gunung.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon-wrap">
                        <i class="bi bi-flower2"></i>
                    </div>
                    <h3>Kebun Tanaman Herbal Organik</h3>
                    <p>Eksplorasi tanaman obat keluarga (TOGA), sereh wangi, jahe merah, dan temulawak dengan panduan langsung praktisi herbal kami.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon-wrap">
                        <i class="bi bi-stars"></i>
                    </div>
                    <h3>Stargazing &amp; Ekologi Malam</h3>
                    <p>Pengamatan rasi bintang di langit bebas polusi cahaya dipadukan dengan sesi api unggun hangat dan cerita kearifan lokal alam sekitar.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Glamping Showcase Section -->
    <section id="glamping" class="glamping-section">
        <div class="container">
            <div class="section-header">
                <div class="section-tag"><i class="bi bi-gem"></i> Akomodasi Eksklusif</div>
                <h2 class="section-title">Pilihan Glamping Mewah di Tengah Alam</h2>
                <p class="section-subtitle">
                    Setiap tenda dirancang dengan standar kenyamanan hotel berbintang, teras kayu pribadi dengan pemandangan lembah, serta fasilitas modern.
                </p>
            </div>

            <div class="glamping-grid">
                <?php foreach ($glampingUnits as $unit): ?>
                <div class="glamping-card">
                    <div class="glamping-img-box">
                        <img src="<?= BASE_URL ?>/<?= e($unit['image'] ?: 'assets/images/hero_glamping.jpg') ?>" alt="<?= e($unit['name']) ?>" loading="lazy">
                        <div class="glamping-badge">
                            <i class="bi bi-patch-check-fill text-gold"></i> Unit Favorit
                        </div>
                        <div class="glamping-price-tag">
                            <span class="amount"><?= format_rupiah($unit['price_per_night']) ?></span>
                            <span class="unit">/ malam (termasuk sarapan)</span>
                        </div>
                    </div>

                    <div class="glamping-body">
                        <div class="glamping-meta">
                            <span><i class="bi bi-people-fill text-gold"></i> Kapasitas <?= $unit['capacity'] ?> Orang</span>
                            <span><i class="bi bi-moon-stars text-gold"></i> <?= e($unit['bed_type'] ?: 'Kasur Ergonomis') ?></span>
                        </div>

                        <h3><?= e($unit['name']) ?></h3>
                        <p><?= e($unit['short_desc']) ?></p>

                        <div class="glamping-facilities-tags">
                            <?php if (!empty($unit['facilities'])): ?>
                                <?php foreach ($unit['facilities'] as $fac): ?>
                                    <span class="fac-tag">
                                        <i class="bi <?= e($fac['icon'] ?: 'bi-check2-circle') ?>"></i> <?= e($fac['name']) ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="fac-tag"><i class="bi bi-wifi"></i> Free Wi-Fi</span>
                                <span class="fac-tag"><i class="bi bi-droplet"></i> Water Heater</span>
                                <span class="fac-tag"><i class="bi bi-fire"></i> Api Unggun</span>
                            <?php endif; ?>
                        </div>

                        <div class="glamping-card-actions">
                            <a href="<?= BASE_URL ?>/reservation.php?unit_id=<?= $unit['id'] ?>" class="btn btn-gold" style="flex: 1;">
                                <i class="bi bi-calendar-plus"></i> Reservasi Unit Ini
                            </a>
                            <a href="https://api.whatsapp.com/send?phone=<?= preg_replace('/[^0-9]/', '', $adminPhone) ?>&text=Halo%20Admin,%20saya%20tertarik%20tanya%20unit%20glamping%20<?= urlencode($unit['name']) ?>" target="_blank" class="btn btn-outline-white" style="color: var(--color-forest-dark); border-color: #dcd7ce; width: 44px; padding: 0;" title="Tanya via WhatsApp">
                                <i class="bi bi-whatsapp" style="color: #25d366; font-size: 1.1rem;"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Paradise Forest Cafe Section -->
    <section id="cafe" class="cafe-section">
        <div class="container">
            <div class="section-header">
                <div class="section-tag" style="background: rgba(212, 175, 55, 0.2); color: var(--color-gold-light);"><i class="bi bi-cup-hot-fill"></i> Suasana Alami</div>
                <h2 class="section-title">Paradise Forest Cafe</h2>
                <p class="section-subtitle">
                    Menyeruput kopi hangat di bawah rindangnya pohon pinus dengan panorama lembah berkabut. Sajian kopi spesialti, minuman herbal, dan hidangan lezat.
                </p>
            </div>

            <!-- Visual Banner -->
            <div class="cafe-feature-banner">
                <img src="<?= BASE_URL ?>/assets/images/cafe_nature.jpg" alt="Suasana Paradise Forest Cafe" loading="lazy">
                <div class="cafe-banner-glass">
                    <div class="cafe-banner-text">
                        <div class="section-tag" style="background: rgba(255,255,255,0.15); color: #fff; margin-bottom: 12px;">Farm-to-Table Concept</div>
                        <h3>Kopi Segar &amp; Hangatnya Rempah Alami</h3>
                        <p>Duduk santai di dek kayu terbuka sambil menikmati semilir angin sejuk pegunungan dan alunan suara gemercik alam yang menenangkan jiwa.</p>
                        <a href="<?= BASE_URL ?>/reservation.php" class="btn btn-gold">
                            <i class="bi bi-ticket-perforated"></i> Reservasi Meja / Paket Cafe
                        </a>
                    </div>
                </div>
            </div>

            <!-- Menu Highlight Grid -->
            <div class="cafe-menu-grid">
                <?php foreach ($cafeItems as $item): ?>
                <div class="cafe-item-card">
                    <img src="<?= BASE_URL ?>/<?= e($item['image'] ?: 'assets/images/cafe_nature.jpg') ?>" class="cafe-item-thumb" alt="<?= e($item['name']) ?>">
                    <div class="cafe-item-info">
                        <div class="cafe-item-category"><?= e($item['category']) ?></div>
                        <h4 class="cafe-item-name"><?= e($item['name']) ?></h4>
                        <p class="cafe-item-desc"><?= e($item['description']) ?></p>
                        <div class="cafe-item-price"><?= format_rupiah($item['price']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Resort Facilities & Experience -->
    <section id="facilities" class="edu-section" style="background: #ffffff;">
        <div class="container">
            <div class="section-header">
                <div class="section-tag"><i class="bi bi-shield-check"></i> Layanan Prima</div>
                <h2 class="section-title">Fasilitas Lengkap &amp; Keamanan Terjamin</h2>
                <p class="section-subtitle">
                    Kenyamanan dan keselamatan Anda adalah prioritas utama kami dengan standar keramahan terbaik.
                </p>
            </div>

            <div class="edu-grid">
                <div class="edu-card">
                    <div class="edu-icon-wrap"><i class="bi bi-wifi"></i></div>
                    <h3>Internet Cepat Satelit</h3>
                    <p>Tetap terhubung untuk bekerja atau berbagi momen liburan terbaik dengan koneksi Wi-Fi berkecepatan tinggi.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon-wrap"><i class="bi bi-shield-lock"></i></div>
                    <h3>Keamanan 24 Jam &amp; CCTV</h3>
                    <p>Petugas keamanan siaga 24 jam dan pantauan kamera memastikan kenyamanan menginap Anda dan keluarga.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon-wrap"><i class="bi bi-qr-code"></i></div>
                    <h3>Pembayaran QRIS &amp; WA Instan</h3>
                    <p>Sistem reservasi modern, bayar praktis via QRIS (GoPay, OVO, Dana, ShopeePay, BCA), konfirmasi langsung ke WhatsApp resmi.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon-wrap"><i class="bi bi-p-square"></i></div>
                    <h3>Parkir Luas &amp; Musholla</h3>
                    <p>Area parkir kendaraan roda dua dan roda empat yang aman serta fasilitas tempat ibadah yang bersih dan nyaman.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 9:16 Vertical Visual Gallery (Reels & Stories) -->
    <section id="gallery" class="gallery-section">
        <div class="container">
            <div class="section-header">
                <div class="section-tag" style="background: rgba(212, 175, 55, 0.2); color: var(--color-gold-light);">
                    <i class="bi bi-camera-reels-fill"></i> Visual &amp; Suasana
                </div>
                <h2 class="section-title">Galeri Rimba Rasio 9:16</h2>
                <p class="section-subtitle">
                    Nikmati keindahan glamping dan cafe alam dalam format potret sinematik (*reels &amp; stories*). Klik untuk melihat lebih dekat.
                </p>
            </div>

            <!-- Filter Pills -->
            <div class="gallery-filter-tabs">
                <button class="filter-pill active" data-filter="all">Semua Visual</button>
                <button class="filter-pill" data-filter="Glamping">Glamping Mewah</button>
                <button class="filter-pill" data-filter="Cafe Alam">Cafe Rimba</button>
                <button class="filter-pill" data-filter="Edu-Tourisme">Edu-Tourisme</button>
                <button class="filter-pill" data-filter="Suasana Rimba">Suasana Rimba</button>
            </div>

            <!-- 9:16 Cards Grid -->
            <div class="gallery-grid-916">
                <?php foreach ($galleryItems as $item): 
                    $mediaSrc = (strpos($item['media_url'], 'http') === 0) ? $item['media_url'] : BASE_URL . '/' . $item['media_url'];
                ?>
                <div class="gallery-story-item" 
                     data-category="<?= e($item['category']) ?>" 
                     data-type="<?= e($item['media_type']) ?>" 
                     data-url="<?= e($mediaSrc) ?>">

                    <?php if ($item['media_type'] === 'video'): ?>
                        <div class="gallery-type-badge" style="background: rgba(220, 38, 38, 0.85); color: #fff;">
                            <i class="bi bi-play-circle-fill"></i> Video 9:16
                        </div>
                        <video src="<?= e($mediaSrc) ?>" muted loop onmouseover="this.play()" onmouseout="this.pause()" playsinline></video>
                        <div class="gallery-play-indicator">
                            <i class="bi bi-play-fill"></i>
                        </div>
                    <?php else: ?>
                        <div class="gallery-type-badge">
                            <i class="bi bi-camera-fill"></i> Foto 9:16
                        </div>
                        <img src="<?= e($mediaSrc) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                    <?php endif; ?>

                    <div class="gallery-story-content">
                        <div class="gallery-story-cat"><?= e($item['category']) ?></div>
                        <h4 class="gallery-story-title"><?= e($item['title']) ?></h4>
                        <?php if (!empty($item['caption'])): ?>
                            <p class="gallery-story-caption"><?= e($item['caption']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Lightbox Modal for 9:16 Media -->
    <div id="galleryLightbox" class="lightbox-modal">
        <button id="lightboxClose" class="lightbox-close-btn" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        <div id="lightboxMediaBox" class="lightbox-content-box"></div>
    </div>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <div class="site-brand" style="margin-bottom: 16px;">
                        <div class="brand-icon"><i class="bi bi-tree-fill"></i></div>
                        <div>
                            <div class="brand-title">JAVA IN PARADISE</div>
                            <div class="brand-subtitle">Edu-Tourisme &amp; Glamping</div>
                        </div>
                    </div>
                    <p>Destinasi wisata alam terpadu berkonsep kelestarian lingkungan (*eco-tourism*), menghadirkan ketenangan glamping mewah dan kehangatan cafe rimba di Jawa Barat.</p>
                    <div style="margin-top: 20px;">
                        <a href="https://api.whatsapp.com/send?phone=<?= preg_replace('/[^0-9]/', '', $adminPhone) ?>" target="_blank" class="btn btn-whatsapp">
                            <i class="bi bi-whatsapp"></i> Chat Layanan Pelanggan
                        </a>
                    </div>
                </div>

                <div class="footer-col">
                    <h4>Navigasi Cepat</h4>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>/">Beranda Utama</a></li>
                        <li><a href="#glamping">Pilihan Glamping</a></li>
                        <li><a href="#cafe">Cafe Alam &amp; Menu</a></li>
                        <li><a href="#edutour">Program Edukasi Alam</a></li>
                        <li><a href="<?= BASE_URL ?>/reservation.php">Formulir Pemesanan</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Informasi Wisata</h4>
                    <ul class="footer-links">
                        <li><i class="bi bi-clock text-gold"></i> Check-in: 14.00 WIB</li>
                        <li><i class="bi bi-clock text-gold"></i> Check-out: 12.00 WIB</li>
                        <li><i class="bi bi-cup-hot text-gold"></i> Cafe: 07.00 - 22.00 WIB</li>
                        <li><i class="bi bi-shield-check text-gold"></i> Pembayaran: QRIS Resmi</li>
                        <li><a href="<?= BASE_URL ?>/admin/login.php" style="color: var(--color-gold-light);"><i class="bi bi-lock-fill"></i> Login Admin</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Kontak &amp; Lokasi</h4>
                    <p style="margin-bottom: 10px;"><i class="bi bi-geo-alt-fill text-gold"></i> <?= e($address) ?></p>
                    <p style="margin-bottom: 10px;"><i class="bi bi-telephone-fill text-gold"></i> +<?= e($adminPhone) ?></p>
                    <p><i class="bi bi-envelope-fill text-gold"></i> <?= e(get_setting('email', 'reservation@javainparadise.id')) ?></p>
                </div>
            </div>

            <div class="footer-bottom">
                <div>&copy; <?= date('Y') ?> <strong><?= e($siteName) ?></strong>. Seluruh Hak Cipta Dilindungi.</div>
                <div>Dirancang dengan Keamanan &amp; Estetika Tinggi untuk Edu-Tourisme Nusantara.</div>
            </div>
        </div>
    </footer>

    <!-- Interactive JS -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
