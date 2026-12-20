<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

require_admin();
$adminUser = get_logged_in_admin();
$pdo = get_db_connection();

// Count pending bookings
$stmtPending = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Pending'");
$pendingCount = $stmtPending->fetchColumn();

// Current script name for active tab
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="admin-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo-icon">
            <i class="bi bi-tree-fill"></i>
        </div>
        <div>
            <div class="sidebar-title">JAVA IN PARADISE</div>
            <div class="sidebar-subtitle">Panel Pengelola</div>
        </div>
    </div>

    <ul class="sidebar-nav">
        <li>
            <a href="<?= BASE_URL ?>/admin/index.php" class="nav-item-link <?= ($currentPage === 'index.php') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/bookings.php" class="nav-item-link <?= ($currentPage === 'bookings.php') ? 'active' : '' ?>">
                <i class="bi bi-calendar-check"></i> Reservasi &amp; Tiket
                <?php if ($pendingCount > 0): ?>
                    <span style="background: var(--admin-warning); color: #fff; border-radius: 50px; font-size: 0.72rem; padding: 2px 7px; margin-left: auto; font-weight: 700;">
                        <?= $pendingCount ?>
                    </span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/glamping.php" class="nav-item-link <?= ($currentPage === 'glamping.php') ? 'active' : '' ?>">
                <i class="bi bi-house-door"></i> Tipe Glamping &amp; Tarif
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/facilities.php" class="nav-item-link <?= ($currentPage === 'facilities.php') ? 'active' : '' ?>">
                <i class="bi bi-stars"></i> Fasilitas Glamping
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/cafe.php" class="nav-item-link <?= ($currentPage === 'cafe.php') ? 'active' : '' ?>">
                <i class="bi bi-cup-hot"></i> Menu Cafe Rimba
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/gallery.php" class="nav-item-link <?= ($currentPage === 'gallery.php') ? 'active' : '' ?>">
                <i class="bi bi-collection-play"></i> Galeri Rimba (9:16)
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/settings.php" class="nav-item-link <?= ($currentPage === 'settings.php') ? 'active' : '' ?>">
                <i class="bi bi-gear"></i> QRIS &amp; Pengaturan WA
            </a>
        </li>
        <li style="margin-top: 15px; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 15px;">
            <a href="<?= BASE_URL ?>/" target="_blank" class="nav-item-link">
                <i class="bi bi-box-arrow-up-right"></i> Lihat Website Publik
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/admin/logout.php" class="nav-item-link" style="color: #f87171;">
            <i class="bi bi-box-arrow-right"></i> Keluar (Logout)
        </a>
    </div>
</div>
