<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

require_admin();
$pdo = get_db_connection();
$flash = get_flash();
$errors = [];

// Handle Actions (Add, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $title = trim($_POST['title'] ?? '');
            $caption = trim($_POST['caption'] ?? '');
            $category = trim($_POST['category'] ?? 'Glamping');
            $mediaType = $_POST['media_type'] ?? 'image';
            $externalUrl = trim($_POST['external_url'] ?? '');

            if (empty($title)) {
                $errors[] = 'Judul media galeri wajib diisi.';
            }

            $mediaUrl = '';

            // Handle file upload if present
            if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === UPLOAD_ERR_OK) {
                $upload = handle_secure_upload($_FILES['media_file'], 'uploads');
                if ($upload['success']) {
                    $mediaUrl = $upload['file_path'];
                    $mediaType = $upload['media_type']; // auto-detect image or video
                } else {
                    $errors[] = 'Upload media gagal: ' . $upload['error'];
                }
            } elseif (!empty($externalUrl)) {
                // If using external URL (e.g. MP4 link or image link)
                $mediaUrl = $externalUrl;
                // Auto detect if it's mp4/webm
                if (preg_match('/\.(mp4|webm|mov)(\?.*)?$/i', $externalUrl)) {
                    $mediaType = 'video';
                }
            } else {
                $errors[] = 'Silakan unggah file video/gambar atau masukkan URL media.';
            }

            if (empty($errors)) {
                $stmt = $pdo->prepare("INSERT INTO gallery_items (title, caption, media_type, media_url, category, is_featured) VALUES (?, ?, ?, ?, ?, 1)");
                $stmt->execute([$title, $caption, $mediaType, $mediaUrl, $category]);
                set_flash('success', "Media '{$title}' rasio 9:16 berhasil ditambahkan ke Galeri.");
                header('Location: ' . BASE_URL . '/admin/gallery.php');
                exit;
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM gallery_items WHERE id = ?")->execute([$id]);
            set_flash('success', 'Media galeri berhasil dihapus.');
            header('Location: ' . BASE_URL . '/admin/gallery.php');
            exit;
        }
    }
}

// Fetch all gallery items
$stmt = $pdo->query("SELECT * FROM gallery_items ORDER BY id DESC");
$galleryItems = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Galeri Media (Rasio 9:16) - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
    <style>
        .gallery-card-916 {
            width: 100%;
            aspect-ratio: 9 / 16;
            background: #071910;
            border-radius: 14px;
            overflow: hidden;
            position: relative;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            border: 1px solid #e2e8f0;
        }
        .gallery-card-916 img, .gallery-card-916 video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .gallery-badge-overlay {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(0,0,0,0.65);
            backdrop-filter: blur(4px);
            color: #fff;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.72rem;
            font-weight: 700;
        }
        .gallery-info-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 16px 12px 12px 12px;
            background: linear-gradient(0deg, rgba(7,25,16,0.92) 0%, rgba(7,25,16,0.6) 60%, transparent 100%);
            color: #ffffff;
        }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <?php include __DIR__ . '/inc_nav.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--admin-primary);">Manajemen Galeri Visual (Rasio 9:16 Video &amp; Foto)</h2>
            </div>
            <div>
                <a href="#formGallery" class="btn-sm btn-admin-primary">
                    <i class="bi bi-cloud-arrow-up"></i> Upload Media Baru
                </a>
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
                    <div><?= e(implode('<br>', $errors)) ?></div>
                </div>
            <?php endif; ?>

            <div class="grid-2" style="grid-template-columns: 1.5fr 1fr; align-items: start;">
                
                <!-- Left: Grid of 9:16 Cards -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="bi bi-collection-play-fill"></i> Koleksi Media Format 9:16 (Stories &amp; Reels)</h3>
                        <span style="font-size: 0.85rem; color: var(--admin-muted);"><?= count($galleryItems) ?> Item</span>
                    </div>

                    <div style="padding: 24px;">
                        <?php if (empty($galleryItems)): ?>
                            <div style="text-align: center; color: var(--admin-muted); padding: 40px;">
                                Belum ada media galeri. Silakan unggah video atau foto 9:16 melalui formulir.
                            </div>
                        <?php else: ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 18px;">
                                <?php foreach ($galleryItems as $item): ?>
                                <div>
                                    <div class="gallery-card-916">
                                        <?php if ($item['media_type'] === 'video'): ?>
                                            <video src="<?= (strpos($item['media_url'], 'http') === 0) ? e($item['media_url']) : BASE_URL . '/' . e($item['media_url']) ?>" muted loop onmouseover="this.play()" onmouseout="this.pause()" playsinline></video>
                                            <div class="gallery-badge-overlay" style="background: rgba(220, 38, 38, 0.8);">
                                                <i class="bi bi-play-circle-fill"></i> Video
                                            </div>
                                        <?php else: ?>
                                            <img src="<?= (strpos($item['media_url'], 'http') === 0) ? e($item['media_url']) : BASE_URL . '/' . e($item['media_url']) ?>" alt="<?= e($item['title']) ?>">
                                            <div class="gallery-badge-overlay">
                                                <i class="bi bi-image-fill"></i> Foto
                                            </div>
                                        <?php endif; ?>

                                        <div class="gallery-info-overlay">
                                            <div style="font-size: 0.68rem; text-transform: uppercase; color: var(--admin-accent); font-weight: 700;"><?= e($item['category']) ?></div>
                                            <div style="font-size: 0.82rem; font-weight: 700; line-height: 1.2; margin-top: 2px;"><?= e($item['title']) ?></div>
                                        </div>
                                    </div>
                                    <div style="margin-top: 8px; display: flex; justify-content: space-between; align-items: center;">
                                        <small style="color: var(--admin-muted); font-size: 0.72rem;"><?= date('d M Y', strtotime($item['created_at'])) ?></small>
                                        <form action="<?= BASE_URL ?>/admin/gallery.php" method="POST" onsubmit="return confirm('Hapus media ini dari galeri?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                            <button type="submit" class="btn-sm btn-admin-danger" style="padding: 3px 8px; font-size: 0.72rem;">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right: Upload / Add Form -->
                <div class="admin-card" id="formGallery">
                    <div class="admin-card-header">
                        <h3><i class="bi bi-plus-circle"></i> Tambah Media 9:16 Baru</h3>
                    </div>

                    <div style="padding: 24px;">
                        <form action="<?= BASE_URL ?>/admin/gallery.php" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="create">

                            <div class="admin-form-group">
                                <label for="title">Judul / Caption Singkat *</label>
                                <input type="text" id="title" name="title" class="admin-input" placeholder="Contoh: Suasana Api Unggun Glamping" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="category">Kategori Media</label>
                                <select id="category" name="category" class="admin-select">
                                    <option value="Glamping">Glamping &amp; Akomodasi</option>
                                    <option value="Cafe Alam">Cafe Rimba</option>
                                    <option value="Edu-Tourisme">Wisata Edukasi &amp; Konservasi</option>
                                    <option value="Suasana Rimba">Suasana Rimba &amp; Sunset</option>
                                </select>
                            </div>

                            <div class="admin-form-group">
                                <label for="media_file"><i class="bi bi-upload"></i> Unggah File Media (Foto / Video)</label>
                                <input type="file" id="media_file" name="media_file" class="admin-input" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm">
                                <small style="color: var(--admin-muted); display: block; margin-top: 4px;">
                                    *Direkomendasikan rasio <strong>9:16</strong> (resolusi seperti 1080x1920). Mendukung foto (JPG, PNG, WEBP) dan video (MP4, WEBM hingga 30MB).
                                </small>
                            </div>

                            <div class="admin-form-group">
                                <label for="external_url"><i class="bi bi-link-45deg"></i> Atau Masukkan URL Media Eksternal</label>
                                <input type="url" id="external_url" name="external_url" class="admin-input" placeholder="https://domain.com/video.mp4 atau link foto">
                                <small style="color: var(--admin-muted); display: block; margin-top: 4px;">
                                    *Dapat menggunakan link file video MP4 langsung dari hosting/CDN luar.
                                </small>
                            </div>

                            <div class="admin-form-group">
                                <label for="caption">Deskripsi / Cerita (Opsional)</label>
                                <textarea id="caption" name="caption" rows="3" class="admin-textarea" placeholder="Tuliskan cerita singkat suasana yang diabadikan..."></textarea>
                            </div>

                            <button type="submit" class="btn-sm btn-admin-primary" style="padding: 12px 24px; font-size: 0.92rem; width: 100%;">
                                <i class="bi bi-cloud-arrow-up"></i> Simpan ke Galeri
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>

</body>
</html>
