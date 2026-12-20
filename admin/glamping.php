<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

require_admin();
$pdo = get_db_connection();
$flash = get_flash();
$errors = [];

// Fetch all available facilities for checkbox selection
$allFacilities = $pdo->query("SELECT * FROM facilities ORDER BY name ASC")->fetchAll();

// Handle Actions (Add, Edit, Delete, Toggle)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $name = trim($_POST['name'] ?? '');
            $capacity = (int)($_POST['capacity'] ?? 2);
            $bedType = trim($_POST['bed_type'] ?? 'Queen Bed');
            $pricePerNight = (float)($_POST['price_per_night'] ?? 0);
            $weekendPrice = (float)($_POST['weekend_price'] ?? $pricePerNight);
            $shortDesc = trim($_POST['short_desc'] ?? '');
            $fullDesc = trim($_POST['full_desc'] ?? '');
            $isAvailable = isset($_POST['is_available']) ? 1 : 0;
            $selectedFacilities = isset($_POST['facilities']) && is_array($_POST['facilities']) ? $_POST['facilities'] : [];

            if (empty($name)) $errors[] = 'Nama tipe glamping wajib diisi.';
            if ($pricePerNight <= 0) $errors[] = 'Tarif per malam harus lebih dari 0.';

            // Generate slug
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

            // Handle Image Upload if provided
            $imagePath = $_POST['existing_image'] ?? 'assets/images/hero_glamping.jpg';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = handle_secure_upload($_FILES['image'], 'uploads');
                if ($uploadResult['success']) {
                    $imagePath = $uploadResult['file_path'];
                } else {
                    $errors[] = 'Upload foto gagal: ' . $uploadResult['error'];
                }
            }

            if (empty($errors)) {
                if ($action === 'create') {
                    $stmt = $pdo->prepare("INSERT INTO glamping_types (name, slug, short_desc, full_desc, capacity, bed_type, price_per_night, weekend_price, image, is_available) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $slug, $shortDesc, $fullDesc, $capacity, $bedType, $pricePerNight, $weekendPrice, $imagePath, $isAvailable]);
                    $newId = $pdo->lastInsertId();

                    // Insert facilities
                    $stmtFac = $pdo->prepare("INSERT INTO glamping_facilities (glamping_id, facility_id) VALUES (?, ?)");
                    foreach ($selectedFacilities as $facId) {
                        $stmtFac->execute([$newId, (int)$facId]);
                    }

                    set_flash('success', "Tipe glamping '{$name}' berhasil ditambahkan!");
                } else {
                    $stmt = $pdo->prepare("UPDATE glamping_types SET name = ?, short_desc = ?, full_desc = ?, capacity = ?, bed_type = ?, price_per_night = ?, weekend_price = ?, image = ?, is_available = ? WHERE id = ?");
                    $stmt->execute([$name, $shortDesc, $fullDesc, $capacity, $bedType, $pricePerNight, $weekendPrice, $imagePath, $isAvailable, $id]);

                    // Sync facilities
                    $pdo->prepare("DELETE FROM glamping_facilities WHERE glamping_id = ?")->execute([$id]);
                    $stmtFac = $pdo->prepare("INSERT INTO glamping_facilities (glamping_id, facility_id) VALUES (?, ?)");
                    foreach ($selectedFacilities as $facId) {
                        $stmtFac->execute([$id, (int)$facId]);
                    }

                    set_flash('success', "Tipe glamping '{$name}' berhasil diperbarui!");
                }
                header('Location: ' . BASE_URL . '/admin/glamping.php');
                exit;
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            // Delete related facilities link and glamping type
            $pdo->prepare("DELETE FROM glamping_facilities WHERE glamping_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM glamping_types WHERE id = ?")->execute([$id]);
            set_flash('success', 'Tipe glamping berhasil dihapus dari sistem.');
            header('Location: ' . BASE_URL . '/admin/glamping.php');
            exit;
        } elseif ($action === 'toggle') {
            $id = (int)$_POST['id'];
            $currentStatus = (int)$_POST['current_status'];
            $newStatus = $currentStatus ? 0 : 1;
            $pdo->prepare("UPDATE glamping_types SET is_available = ? WHERE id = ?")->execute([$newStatus, $id]);
            set_flash('success', 'Status ketersediaan glamping berhasil diubah.');
            header('Location: ' . BASE_URL . '/admin/glamping.php');
            exit;
        }
    }
}

// Check if editing specific unit
$editUnit = null;
$editFacilityIds = [];
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = $pdo->prepare("SELECT * FROM glamping_types WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $editUnit = $stmtEdit->fetch();

    if ($editUnit) {
        $stmtUnitFac = $pdo->prepare("SELECT facility_id FROM glamping_facilities WHERE glamping_id = ?");
        $stmtUnitFac->execute([$editId]);
        $editFacilityIds = $stmtUnitFac->fetchAll(PDO::FETCH_COLUMN);
    }
}

// Fetch all glamping units for table
$stmtAll = $pdo->query("SELECT * FROM glamping_types ORDER BY id ASC");
$glampingList = $stmtAll->fetchAll();

foreach ($glampingList as &$item) {
    $stmtFac = $pdo->prepare("SELECT f.name FROM facilities f 
        JOIN glamping_facilities gf ON f.id = gf.facility_id 
        WHERE gf.glamping_id = ?");
    $stmtFac->execute([$item['id']]);
    $item['facilities_list'] = $stmtFac->fetchAll(PDO::FETCH_COLUMN);
}
unset($item);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Tipe Glamping &amp; Tarif - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>

<div class="admin-wrapper">
    <?php include __DIR__ . '/inc_nav.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--admin-primary);">Manajemen Glamping &amp; Fasilitas</h2>
            </div>
            <div>
                <a href="#formCard" class="btn-sm btn-admin-primary">
                    <i class="bi bi-plus-circle"></i> Tambah Glamping Baru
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
                    <div>
                        <strong>Terjadi Kesalahan:</strong>
                        <ul style="padding-left: 20px; margin-top: 4px;">
                            <?php foreach ($errors as $e): ?>
                                <li><?= e($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Table of Glamping Units -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3><i class="bi bi-house-door-fill"></i> Daftar Unit &amp; Tarif Glamping</h3>
                    <span style="font-size: 0.85rem; color: var(--admin-muted);">Total: <?= count($glampingList) ?> Unit</span>
                </div>

                <div style="overflow-x: auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nama Unit &amp; Bed</th>
                                <th>Kapasitas</th>
                                <th>Tarif / Malam</th>
                                <th>Fasilitas Terpasang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($glampingList)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--admin-muted); padding: 30px;">
                                    Belum ada unit glamping. Silakan isi form di bawah.
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($glampingList as $g): ?>
                                <tr>
                                    <td style="width: 80px;">
                                        <img src="<?= BASE_URL ?>/<?= e($g['image'] ?: 'assets/images/hero_glamping.jpg') ?>" 
                                             style="width: 70px; height: 50px; border-radius: 8px; object-fit: cover;" alt="<?= e($g['name']) ?>">
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--admin-primary); font-size: 0.95rem;"><?= e($g['name']) ?></div>
                                        <div style="font-size: 0.78rem; color: var(--admin-muted);"><?= e($g['bed_type']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: #e2e8f0; color: #334155;">
                                            <i class="bi bi-people"></i> <?= $g['capacity'] ?> Orang
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="color: var(--admin-text); font-size: 0.95rem;"><?= format_rupiah($g['price_per_night']) ?></strong>
                                        <?php if ($g['weekend_price'] && $g['weekend_price'] != $g['price_per_night']): ?>
                                            <div style="font-size: 0.75rem; color: var(--admin-muted);">Weekend: <?= format_rupiah($g['weekend_price']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.8rem; color: var(--admin-muted); max-width: 250px;">
                                            <?= !empty($g['facilities_list']) ? e(implode(', ', array_slice($g['facilities_list'], 0, 4))) . (count($g['facilities_list']) > 4 ? '...' : '') : '-' ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($g['is_available']): ?>
                                            <span class="badge badge-confirmed">Aktif Siap Dipesan</span>
                                        <?php else: ?>
                                            <span class="badge badge-cancelled">Nonaktif / Renovasi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 6px;">
                                            <a href="<?= BASE_URL ?>/admin/glamping.php?edit=<?= $g['id'] ?>#formCard" class="btn-sm btn-admin-outline" title="Edit Data">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </a>
                                            <form action="<?= BASE_URL ?>/admin/glamping.php" method="POST" style="display: inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                                <input type="hidden" name="current_status" value="<?= $g['is_available'] ?>">
                                                <button type="submit" class="btn-sm btn-admin-outline" title="Ubah Status Aktif/Nonaktif">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                            </form>
                                            <form action="<?= BASE_URL ?>/admin/glamping.php" method="POST" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tipe glamping ini?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                                <button type="submit" class="btn-sm btn-admin-danger" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Form: Add or Edit Glamping Type -->
            <div class="admin-card" id="formCard">
                <div class="admin-card-header">
                    <h3>
                        <i class="bi <?= $editUnit ? 'bi-pencil-square' : 'bi-plus-circle' ?>"></i> 
                        <?= $editUnit ? 'Edit Data Glamping: ' . e($editUnit['name']) : 'Form Tambah Tipe Glamping &amp; Tarif Baru' ?>
                    </h3>
                    <?php if ($editUnit): ?>
                        <a href="<?= BASE_URL ?>/admin/glamping.php" class="btn-sm btn-admin-outline">Batal Edit</a>
                    <?php endif; ?>
                </div>

                <div style="padding: 24px;">
                    <form action="<?= BASE_URL ?>/admin/glamping.php" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="<?= $editUnit ? 'update' : 'create' ?>">
                        <?php if ($editUnit): ?>
                            <input type="hidden" name="id" value="<?= $editUnit['id'] ?>">
                            <input type="hidden" name="existing_image" value="<?= e($editUnit['image']) ?>">
                        <?php endif; ?>

                        <div class="grid-2">
                            <div class="admin-form-group">
                                <label for="name">Nama Tipe Glamping *</label>
                                <input type="text" id="name" name="name" class="admin-input" 
                                       placeholder="Contoh: Geodome Sunset View Villa" 
                                       value="<?= e($editUnit['name'] ?? '') ?>" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="bed_type">Tipe Ranjang / Kasur</label>
                                <input type="text" id="bed_type" name="bed_type" class="admin-input" 
                                       placeholder="Contoh: 1 King Bed Suite + Daybed" 
                                       value="<?= e($editUnit['bed_type'] ?? '1 King Bed Suite') ?>">
                            </div>
                        </div>

                        <div class="grid-2">
                            <div class="admin-form-group">
                                <label for="capacity">Kapasitas Tamu (Orang) *</label>
                                <input type="number" id="capacity" name="capacity" class="admin-input" min="1" max="20" 
                                       value="<?= e($editUnit['capacity'] ?? 2) ?>" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="price_per_night">Tarif Per Malam (Hari Kerja) Rp *</label>
                                <input type="number" id="price_per_night" name="price_per_night" class="admin-input" min="0" step="10000" 
                                       placeholder="850000" 
                                       value="<?= e($editUnit['price_per_night'] ?? 850000) ?>" required>
                            </div>
                        </div>

                        <div class="grid-2">
                            <div class="admin-form-group">
                                <label for="weekend_price">Tarif Akhir Pekan (Weekend) Rp</label>
                                <input type="number" id="weekend_price" name="weekend_price" class="admin-input" min="0" step="10000" 
                                       placeholder="1000000" 
                                       value="<?= e($editUnit['weekend_price'] ?? 1000000) ?>">
                            </div>

                            <div class="admin-form-group">
                                <label for="image">Unggah Foto Unit (JPG, PNG, WEBP)</label>
                                <input type="file" id="image" name="image" class="admin-input" accept="image/jpeg,image/png,image/webp">
                                <?php if ($editUnit && !empty($editUnit['image'])): ?>
                                    <small style="color: var(--admin-muted);">Foto saat ini: <?= e($editUnit['image']) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label for="short_desc">Deskripsi Singkat (Tampil di Kartu Depan)</label>
                            <input type="text" id="short_desc" name="short_desc" class="admin-input" 
                                   placeholder="Tenda kubah transparan dengan pemandangan sunrise dan api unggun pribadi." 
                                   value="<?= e($editUnit['short_desc'] ?? '') ?>">
                        </div>

                        <div class="admin-form-group">
                            <label for="full_desc">Deskripsi Lengkap &amp; Pengalaman</label>
                            <textarea id="full_desc" name="full_desc" rows="4" class="admin-textarea" placeholder="Jelaskan fasilitas kamar mandi, pemandangan, dan kenyamanan unit..."><?= e($editUnit['full_desc'] ?? '') ?></textarea>
                        </div>

                        <!-- Facilities Checkboxes -->
                        <div class="admin-form-group">
                            <label><i class="bi bi-check2-square text-gold"></i> Pilih Fasilitas yang Tersedia di Unit Ini:</label>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px; background: #f8fafc; padding: 18px; border-radius: 12px; border: 1px solid var(--admin-border);">
                                <?php foreach ($allFacilities as $fac): ?>
                                    <label style="display: flex; align-items: center; gap: 8px; font-size: 0.88rem; cursor: pointer;">
                                        <input type="checkbox" name="facilities[]" value="<?= $fac['id'] ?>" 
                                            <?= in_array($fac['id'], $editFacilityIds) ? 'checked' : '' ?>>
                                        <i class="bi <?= e($fac['icon'] ?: 'bi-check') ?>"></i> <?= e($fac['name']) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <small style="color: var(--admin-muted); display: block; margin-top: 6px;">
                                *Ingin menambah item fasilitas baru? Atur di menu <strong><a href="<?= BASE_URL ?>/admin/facilities.php" style="color: var(--admin-primary); text-decoration: underline;">Fasilitas Glamping</a></strong>.
                            </small>
                        </div>

                        <div class="admin-form-group" style="margin-top: 10px;">
                            <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                <input type="checkbox" name="is_available" value="1" <?= (!$editUnit || $editUnit['is_available']) ? 'checked' : '' ?>>
                                <span>Aktifkan unit ini dan buka untuk reservasi umum</span>
                            </label>
                        </div>

                        <button type="submit" class="btn-sm btn-admin-primary" style="padding: 12px 24px; font-size: 0.95rem;">
                            <i class="bi bi-save"></i> <?= $editUnit ? 'Simpan Perubahan' : 'Terbitkan Tipe Glamping' ?>
                        </button>
                    </form>
                </div>
            </div>

        </main>
    </div>
</div>

</body>
</html>
