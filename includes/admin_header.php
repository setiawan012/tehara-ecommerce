<?php
require_admin();

$adminPageTitle = $adminPageTitle ?? 'Dashboard Admin';
$adminActive = $adminActive ?? 'dashboard';
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminPageTitle) ?> | Admin <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
    <div class="admin-shell" id="adminShell">
        <!-- Sidebar Admin -->
        <aside class="admin-sidebar" id="adminSidebar" aria-label="Menu Admin">
            <div class="sidebar-brand">
                <a href="<?= e(url('pages/dashboard.php')) ?>" class="sidebar-logo">
                    <span class="sidebar-logo-mark">T</span>
                    <div>
                        <strong><?= e(APP_NAME) ?></strong>
                        <small>Admin Panel</small>
                    </div>
                </a>
                <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Tutup sidebar">&times;</button>
            </div>

            <nav class="sidebar-nav">
                <span class="sidebar-section-label">Utama</span>
                <a href="<?= e(url('pages/dashboard.php')) ?>" class="sidebar-link <?= $adminActive === 'dashboard' ? 'active' : '' ?>">
                    <span class="nav-ico">📊</span> Ringkasan Penjualan
                </a>

                <span class="sidebar-section-label">Katalog Minuman</span>
                <a href="<?= e(url('pages/produk.php')) ?>" class="sidebar-link <?= $adminActive === 'produk' ? 'active' : '' ?>">
                    <span class="nav-ico">🧋</span> Manajemen Produk
                </a>
                <a href="<?= e(url('pages/tambah.php')) ?>" class="sidebar-link <?= $adminActive === 'tambah' ? 'active' : '' ?>">
                    <span class="nav-ico">➕</span> Tambah Produk
                </a>
                <a href="<?= e(url('admin/kategori.php')) ?>" class="sidebar-link <?= $adminActive === 'kategori' ? 'active' : '' ?>">
                    <span class="nav-ico">🏷️</span> Manajemen Kategori
                </a>

                <span class="sidebar-section-label">Transaksi</span>
                <a href="<?= e(url('admin/pesanan.php')) ?>" class="sidebar-link <?= $adminActive === 'pesanan' ? 'active' : '' ?>">
                    <span class="nav-ico">🧾</span> Manajemen Pesanan
                </a>
                <a href="<?= e(url('admin/pelanggan.php')) ?>" class="sidebar-link <?= $adminActive === 'pelanggan' ? 'active' : '' ?>">
                    <span class="nav-ico">👥</span> Data Pelanggan
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="<?= e(url('index.php')) ?>" class="sidebar-link">
                    <span class="nav-ico">🏠</span> Lihat Toko Pelanggan
                </a>
                <a href="<?= e(url('auth/logout.php')) ?>" class="sidebar-link sidebar-logout">
                    <span class="nav-ico">🚪</span> Keluar
                </a>
            </div>
        </aside>

        <!-- Konten Utama -->
        <div class="admin-main">
            <header class="admin-navbar">
                <div class="navbar-left">
                    <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Buka menu admin">
                        <span></span><span></span><span></span>
                    </button>
                    <h1 class="admin-page-title"><?= e($adminPageTitle) ?></h1>
                </div>

                <div class="navbar-right">
                    <a href="<?= e(url('index.php')) ?>" class="btn-admin-outline" target="_blank" rel="noopener">Pratinjau Toko</a>
                    <div class="admin-user-chip">
                        <span class="admin-avatar"><?= e(strtoupper(substr($user['nama'] ?? 'A', 0, 1))) ?></span>
                        <div>
                            <strong><?= e($user['nama'] ?? 'Admin') ?></strong>
                            <small>Administrator</small>
                        </div>
                    </div>
                </div>
            </header>

            <main class="admin-content">
                <?php if ($flash): ?>
                    <div class="admin-alert admin-alert-<?= e($flash['type']) ?> dismissible" role="status">
                        <span><?= e($flash['message']) ?></span>
                        <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
                    </div>
                <?php endif; ?>
