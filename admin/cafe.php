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
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan CSRF tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $name = trim($_POST['name'] ?? '');
            $category = trim($_POST['category'] ?? 'Kopi Spesial');
            $price = (float)($_POST['price'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            $isPopular = isset($_POST['is_popular']) ? 1 : 0;

            if (empty($name)) $errors[] = 'Nama item menu wajib diisi.';
            if ($price <= 0) $errors[] = 'Harga menu harus lebih dari 0.';

            $imagePath = $_POST['existing_image'] ?? 'assets/images/cafe_nature.jpg';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload = handle_secure_upload($_FILES['image'], 'uploads');
                if ($upload['success']) {
                    $imagePath = $upload['file_path'];
                } else {
                    $errors[] = 'Upload foto gagal: ' . $upload['error'];
                }
            }

            if (empty($errors)) {
                if ($action === 'create') {
                    $stmt = $pdo->prepare("INSERT INTO cafe_items (name, category, price, description, image, is_popular) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $category, $price, $description, $imagePath, $isPopular]);
                    set_flash('success', "Menu '{$name}' berhasil ditambahkan ke Cafe Rimba.");
                } else {
                    $id = (int)$_POST['id'];
                    $stmt = $pdo->prepare("UPDATE cafe_items SET name = ?, category = ?, price = ?, description = ?, image = ?, is_popular = ? WHERE id = ?");
                    $stmt->execute([$name, $category, $price, $description, $imagePath, $isPopular, $id]);
                    set_flash('success', "Menu '{$name}' berhasil diperbarui.");
                }
                header('Location: ' . BASE_URL . '/admin/cafe.php');
                exit;
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM cafe_items WHERE id = ?")->execute([$id]);
            set_flash('success', 'Item menu cafe berhasil dihapus.');
            header('Location: ' . BASE_URL . '/admin/cafe.php');
            exit;
        }
    }
}

// Edit item
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM cafe_items WHERE id = ?");
    $stmt->execute([$editId]);
    $editItem = $stmt->fetch();
}

// Fetch all cafe items
$cafeItems = $pdo->query("SELECT * FROM cafe_items ORDER BY category ASC, id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu Cafe Rimba - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>

<div class="admin-wrapper">
    <?php include __DIR__ . '/inc_nav.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--admin-primary);">Manajemen Menu Paradise Forest Cafe</h2>
            </div>
            <div>
                <a href="#formCafe" class="btn-sm btn-admin-primary">
                    <i class="bi bi-plus-circle"></i> Tambah Menu Baru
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
                <!-- Left: Table of Menu Items -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="bi bi-cup-hot-fill"></i> Daftar Menu Cafe Rimba</h3>
                        <span style="font-size: 0.85rem; color: var(--admin-muted);"><?= count($cafeItems) ?> Menu</span>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Menu</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($cafeItems)): ?>
                                    <tr><td colspan="4" style="text-align: center; color: var(--admin-muted); padding: 30px;">Belum ada menu cafe.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($cafeItems as $item): ?>
                                    <tr>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <img src="<?= BASE_URL ?>/<?= e($item['image'] ?: 'assets/images/cafe_nature.jpg') ?>" 
                                                     style="width: 44px; height: 44px; border-radius: 8px; object-fit: cover;" alt="<?= e($item['name']) ?>">
                                                <div>
                                                    <div style="font-weight: 700; color: var(--admin-text);"><?= e($item['name']) ?></div>
                                                    <?php if ($item['is_popular']): ?>
                                                        <span class="badge" style="background: #fef3c7; color: #b45309; font-size: 0.68rem;">Favorit Tamu</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge" style="background: #f1f5f9; color: #475569;"><?= e($item['category']) ?></span></td>
                                        <td><strong style="color: var(--admin-primary);"><?= format_rupiah($item['price']) ?></strong></td>
                                        <td>
                                            <div style="display: flex; gap: 6px;">
                                                <a href="<?= BASE_URL ?>/admin/cafe.php?edit=<?= $item['id'] ?>#formCafe" class="btn-sm btn-admin-outline" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form action="<?= BASE_URL ?>/admin/cafe.php" method="POST" style="display: inline;" onsubmit="return confirm('Hapus menu ini?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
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
                <div class="admin-card" id="formCafe">
                    <div class="admin-card-header">
                        <h3><i class="bi <?= $editItem ? 'bi-pencil' : 'bi-plus-circle' ?>"></i> <?= $editItem ? 'Edit Menu Cafe' : 'Tambah Menu Baru' ?></h3>
                        <?php if ($editItem): ?>
                            <a href="<?= BASE_URL ?>/admin/cafe.php" class="btn-sm btn-admin-outline">Batal</a>
                        <?php endif; ?>
                    </div>

                    <div style="padding: 24px;">
                        <form action="<?= BASE_URL ?>/admin/cafe.php" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
                            <?php if ($editItem): ?>
                                <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
                                <input type="hidden" name="existing_image" value="<?= e($editItem['image']) ?>">
                            <?php endif; ?>

                            <div class="admin-form-group">
                                <label for="name">Nama Minuman / Hidangan *</label>
                                <input type="text" id="name" name="name" class="admin-input" 
                                       placeholder="Contoh: Cold Brew Single Origin" 
                                       value="<?= e($editItem['name'] ?? '') ?>" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="category">Kategori Menu</label>
                                <select id="category" name="category" class="admin-select">
                                    <?php 
                                    $categories = ['Kopi Spesial', 'Minuman Herbal Tradisional', 'Hidangan Utama', 'Pastry & Roti Alam', 'Camilan Santai', 'Teh & Cokelat'];
                                    foreach ($categories as $cat): ?>
                                        <option value="<?= $cat ?>" <?= (($editItem['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                                            <?= $cat ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="admin-form-group">
                                <label for="price">Harga (Rp) *</label>
                                <input type="number" id="price" name="price" class="admin-input" min="0" step="1000" 
                                       placeholder="28000" 
                                       value="<?= e($editItem['price'] ?? 28000) ?>" required>
                            </div>

                            <div class="admin-form-group">
                                <label for="description">Deskripsi Rasa &amp; Komposisi</label>
                                <textarea id="description" name="description" rows="3" class="admin-textarea" placeholder="Jelaskan aroma, bahan segar perkebunan..."><?= e($editItem['description'] ?? '') ?></textarea>
                            </div>

                            <div class="admin-form-group">
                                <label for="image">Unggah Foto Menu (Opsional)</label>
                                <input type="file" id="image" name="image" class="admin-input" accept="image/jpeg,image/png,image/webp">
                            </div>

                            <div class="admin-form-group">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" name="is_popular" value="1" <?= (!empty($editItem['is_popular'])) ? 'checked' : '' ?>>
                                    <span>Tandai sebagai Menu Unggulan (Tampil di Beranda)</span>
                                </label>
                            </div>

                            <button type="submit" class="btn-sm btn-admin-primary" style="padding: 10px 22px; font-size: 0.92rem;">
                                <i class="bi bi-save"></i> <?= $editItem ? 'Simpan Menu' : 'Tambahkan ke Menu' ?>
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
