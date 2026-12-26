<?php
$pageTitle = $pageTitle ?? APP_NAME . ' - Minuman Kekinian Non-Kopi';
$activePage = $activePage ?? '';
$user = current_user();
$cartCount = cart_count();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TEHARA - Kedai es teh modern dan minuman kekinian non-kopi: Tea Series, Milk Series, dan Premium Series segar setiap hari.">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body data-base-url="<?= e(BASE_URL) ?>">
    <header class="site-header" id="siteHeader">
        <div class="container nav-container">
            <a href="<?= e(url('index.php')) ?>" class="brand-logo" aria-label="<?= e(APP_NAME) ?> Beranda">
                <span class="brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="36" height="36" rx="11" fill="url(#teharaGrad)"/>
                        <path d="M12 13H24L22.5 26.5C22.3 27.9 21.1 29 19.7 29H16.3C14.9 29 13.7 27.9 13.5 26.5L12 13Z" fill="#FFFFFF"/>
                        <path d="M11 11.5C11 10.7 11.7 10 12.5 10H23.5C24.3 10 25 10.7 25 11.5H11Z" fill="#FFE082"/>
                        <path d="M19 6L17.5 15" stroke="#FFF3E0" stroke-width="2.2" stroke-linecap="round"/>
                        <circle cx="17.5" cy="21" r="2.2" fill="#FF8F00"/>
                        <defs>
                            <linearGradient id="teharaGrad" x1="0" y1="0" x2="36" y2="36" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#FF6B00"/>
                                <stop offset="1" stop-color="#FFB800"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong><?= e(APP_NAME) ?></strong>
                    <small>Modern Tea Bar</small>
                </span>
            </a>

            <nav class="main-nav" id="mainNav" aria-label="Navigasi Utama">
                <a href="<?= e(url('index.php')) ?>" class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>">Beranda</a>
                <a href="<?= e(url('customer/menu.php')) ?>" class="nav-link <?= $activePage === 'menu' ? 'active' : '' ?>">Menu Minuman</a>
                <a href="<?= e(url('index.php#promo')) ?>" class="nav-link">Promo</a>
                <a href="<?= e(url('index.php#tentang')) ?>" class="nav-link">Info Toko</a>
                <?php if ($user && $user['role'] === 'customer'): ?>
                    <a href="<?= e(url('customer/riwayat.php')) ?>" class="nav-link <?= $activePage === 'riwayat' ? 'active' : '' ?>">Pesanan Saya</a>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'admin'): ?>
                    <a href="<?= e(url('pages/dashboard.php')) ?>" class="nav-link nav-link-admin">Dashboard Admin</a>
                <?php endif; ?>
            </nav>

            <div class="nav-actions">
                <a href="<?= e(url('customer/keranjang.php')) ?>" class="cart-btn <?= $activePage === 'keranjang' ? 'active' : '' ?>" aria-label="Keranjang Belanja">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span class="cart-label">Keranjang</span>
                    <span class="cart-badge" id="cartBadge"><?= (int) $cartCount ?></span>
                </a>

                <?php if ($user): ?>
                    <div class="user-pill">
                        <span class="user-avatar" aria-hidden="true"><?= e(strtoupper(substr($user['nama'], 0, 1))) ?></span>
                        <span class="user-name"><?= e(explode(' ', $user['nama'])[0]) ?></span>
                    </div>
                    <a href="<?= e(url('auth/logout.php')) ?>" class="btn btn-outline btn-sm">Keluar</a>
                <?php else: ?>
                    <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-ghost btn-sm">Masuk</a>
                    <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary btn-sm">Daftar</a>
                <?php endif; ?>

                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu navigasi" aria-expanded="false">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    <main class="site-main">
        <?php if ($flash): ?>
            <div class="container flash-container">
                <div class="alert alert-<?= e($flash['type']) ?> dismissible" role="status">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Tutup pemberitahuan">&times;</button>
                </div>
            </div>
        <?php endif; ?>
