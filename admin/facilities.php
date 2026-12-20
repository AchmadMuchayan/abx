<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

require_admin();
$pdo = get_db_connection();
$flash = get_flash();
$errors = [];

// Handle Actions (Add, Edit, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        $errors[] = 'Token keamanan CSRF tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $name = trim($_POST['name'] ?? '');
            $icon = trim($_POST['icon'] ?? 'bi-check-circle');
            $category = trim($_POST['category'] ?? 'glamping');

            if (empty($name)) {
                $errors[] = 'Nama fasilitas wajib diisi.';
            } else {
                if ($action === 'create') {
                    $stmt = $pdo->prepare("INSERT INTO facilities (name, icon, category) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $icon, $category]);
                    set_flash('success', "Fasilitas '{$name}' berhasil ditambahkan.");
                } else {
                    $id = (int)$_POST['id'];
                    $stmt = $pdo->prepare("UPDATE facilities SET name = ?, icon = ?, category = ? WHERE id = ?");
                    $stmt->execute([$name, $icon, $category, $id]);
                    set_flash('success', "Fasilitas '{$name}' berhasil diperbarui.");
                }
                header('Location: ' . BASE_URL . '/admin/facilities.php');
                exit;
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM glamping_facilities WHERE facility_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM facilities WHERE id = ?")->execute([$id]);
            set_flash('success', 'Fasilitas berhasil dihapus.');
            header('Location: ' . BASE_URL . '/admin/facilities.php');
            exit;
        }
    }
}

// Edit item if requested
$editFac = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM facilities WHERE id = ?");
    $stmt->execute([$editId]);
    $editFac = $stmt->fetch();
}

// Fetch all facilities with count of glamping units using it
$stmtList = $pdo->query("SELECT f.*, COUNT(gf.glamping_id) as total_units 
    FROM facilities f 
    LEFT JOIN glamping_facilities gf ON f.id = gf.facility_id 
    GROUP BY f.id 
    ORDER BY f.id ASC");
$facilities = $stmtList->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Fasilitas Glamping - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>

<div class="admin-wrapper">
    <?php include __DIR__ . '/inc_nav.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--admin-primary);">Master Data Fasilitas Glamping</h2>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/admin/glamping.php" class="btn-sm btn-admin-outline">
                    <i class="bi bi-arrow-left"></i> Kembali ke Tipe Glamping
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

            <div class="grid-2">
                <!-- Left: Facilities List -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="bi bi-list-stars"></i> Daftar Fasilitas Resort</h3>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Ikon</th>
                                    <th>Nama Fasilitas</th>
                                    <th>Terpasang</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($facilities)): ?>
                                    <tr><td colspan="4" style="text-align: center; color: var(--admin-muted); padding: 20px;">Belum ada fasilitas.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($facilities as $f): ?>
                                    <tr>
                                        <td>
                                            <div style="width: 36px; height: 36px; border-radius: 8px; background: #e0f2fe; color: #0369a1; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                                                <i class="bi <?= e($f['icon'] ?: 'bi-check') ?>"></i>
                                            </div>
                                        </td>
                                        <td>
                                            <strong style="color: var(--admin-text);"><?= e($f['name']) ?></strong>
                                            <div style="font-size: 0.75rem; color: var(--admin-muted);"><?= e($f['icon']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge" style="background: #f1f5f9; color: #475569;">
                                                <?= $f['total_units'] ?> Unit
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 6px;">
                                                <a href="<?= BASE_URL ?>/admin/facilities.php?edit=<?= $f['id'] ?>" class="btn-sm btn-admin-outline" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form action="<?= BASE_URL ?>/admin/facilities.php" method="POST" style="display: inline;" onsubmit="return confirm('Hapus fasilitas ini?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= $f['id'] ?>">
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

                <!-- Right: Add / Edit Form -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="bi <?= $editFac ? 'bi-pencil' : 'bi-plus-circle' ?>"></i> <?= $editFac ? 'Edit Fasilitas' : 'Tambah Fasilitas Baru' ?></h3>
                        <?php if ($editFac): ?>
                            <a href="<?= BASE_URL ?>/admin/facilities.php" class="btn-sm btn-admin-outline">Batal</a>
                        <?php endif; ?>
                    </div>

                    <div style="padding: 24px;">
                        <form action="<?= BASE_URL ?>/admin/facilities.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= $editFac ? 'update' : 'create' ?>">
                            <?php if ($editFac): ?>
                                <input type="hidden" name="id" value="<?= $editFac['id'] ?>">
                            <?php endif; ?>

                            <div class="admin-form-group">
                                <label for="name">Nama Fasilitas *</label>
                                <input type="text" id="name" name="name" class="admin-input" 
                                       placeholder="Contoh: Private Bonfire Pit (Api Unggun)" 
                                       value="<?= e($editFac['name'] ?? '') ?>" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="icon">Ikon Bootstrap Icons</label>
                                <select id="icon" name="icon" class="admin-select">
                                    <?php 
                                    $sampleIcons = [
                                        'bi-wifi' => 'Wi-Fi / Internet',
                                        'bi-droplet' => 'Air Panas / Water Heater',
                                        'bi-door-open' => 'Kamar Tidur / Bed',
                                        'bi-compass' => 'Pemandangan Lembah / View',
                                        'bi-fire' => 'Api Unggun / Bonfire',
                                        'bi-cup-hot' => 'Sarapan / Kopi Cafe',
                                        'bi-cup' => 'Teh & Minuman Rempah',
                                        'bi-tv' => 'Smart TV & Hiburan',
                                        'bi-lightning-charge' => 'Listrik & Colokan Stopkontak',
                                        'bi-tree' => 'Nuansa Hutan Pinus',
                                        'bi-water' => 'Kolam / Plunge Pool',
                                        'bi-shield-check' => 'Keamanan & Brankas'
                                    ];
                                    foreach ($sampleIcons as $iconClass => $label): ?>
                                        <option value="<?= $iconClass ?>" <?= (($editFac['icon'] ?? '') === $iconClass) ? 'selected' : '' ?>>
                                            <?= $label ?> (<?= $iconClass ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button type="submit" class="btn-sm btn-admin-primary" style="padding: 10px 20px; font-size: 0.9rem; margin-top: 10px;">
                                <i class="bi bi-save"></i> <?= $editFac ? 'Simpan Perubahan' : 'Tambahkan Fasilitas' ?>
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
