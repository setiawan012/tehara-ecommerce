<?php
require_once __DIR__ . '/config/koneksi.php';

// Ambil kategori minuman
$stmtCat = $pdo->query(
    'SELECT c.id, c.nama_kategori, c.slug, c.deskripsi, COUNT(p.id) AS total_produk
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.id ASC'
);
$categories = $stmtCat->fetchAll();

// Ambil produk unggulan
$stmtFeatured = $pdo->query(
    'SELECT p.*, c.nama_kategori, c.slug AS kategori_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_featured = 1 AND p.stok_status = "tersedia"
     ORDER BY p.id ASC
     LIMIT 6'
);
$featuredProducts = $stmtFeatured->fetchAll();

$pageTitle = 'Kedai Es Teh Modern & Minuman Kekinian';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO SECTION -->
<section class="hero-section">
    <div class="container hero-grid">
        <div class="hero-content reveal">
            <span class="hero-pill">100% Non-Kopi &bull; Disajikan Segar Setiap Hari</span>
            <h1 class="hero-title">
                Segarnya <span>Es Teh Modern</span> &amp; Racikan Susu Kekinian
            </h1>
            <p class="hero-subtitle">
                <?= e(APP_TAGLINE) ?>. Nikmati daun teh melati pilihan, perasan buah segar, hingga cream cheese foam lembut dengan harga bersahabat mulai Rp5.000.
            </p>
            <div class="hero-cta">
                <a href="<?= e(url('customer/menu.php')) ?>" class="btn btn-primary btn-lg">
                    Pesan Sekarang
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
                <a href="#promo" class="btn btn-outline btn-lg">Lihat Promo Spesial</a>
            </div>
            <div class="hero-stats">
                <div class="stat-mini">
                    <strong>12+</strong>
                    <span>Varian Non-Kopi</span>
                </div>
                <div class="stat-mini">
                    <strong>Rp5.000</strong>
                    <span>Mulai Dari</span>
                </div>
                <div class="stat-mini">
                    <strong>Regular &amp; Jumbo</strong>
                    <span>Pilihan Ukuran</span>
                </div>
            </div>
        </div>

        <div class="hero-visual reveal">
            <div class="hero-showcase">
                <div class="hero-card hero-card-main">
                    <img src="<?= e(product_image_url('thai-milk-tea.jpg')) ?>" alt="Thai Milk Tea Signature Tehara">
                    <div class="hero-card-caption">
                        <span>Best Seller</span>
                        <strong>Thai Milk Tea</strong>
                    </div>
                </div>
                <div class="hero-card hero-card-top">
                    <img src="<?= e(product_image_url('lemon-tea.jpg')) ?>" alt="Lemon Tea Segar Tehara">
                </div>
                <div class="hero-card hero-card-bottom">
                    <img src="<?= e(product_image_url('strawberry-cheesecake.jpg')) ?>" alt="Strawberry Cheese Cake Tehara">
                </div>
                <div class="hero-float-badge">
                    <span class="float-dot"></span>
                    <div>
                        <small>Fresh Brewed</small>
                        <strong>Daun Teh Pilihan</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- KATEGORI MINUMAN -->
<section class="section-pad">
    <div class="container">
        <div class="section-head reveal">
            <div>
                <span class="section-eyebrow">Kategori Pilihan</span>
                <h2 class="section-title">Temukan Mood Segarmu Hari Ini</h2>
            </div>
            <a href="<?= e(url('customer/menu.php')) ?>" class="link-arrow">Jelajahi Semua Menu &rarr;</a>
        </div>

        <div class="category-grid">
            <?php
            $catIcons = [
                'tea-series'     => '🍋',
                'milk-series'    => '🥛',
                'premium-series' => '🍓',
            ];
            $catImages = [
                'tea-series'     => 'es-teh-original.jpg',
                'milk-series'    => 'taro-milk.jpg',
                'premium-series' => 'strawberry-cheesecake.jpg',
            ];
            foreach ($categories as $cat):
                $slug = $cat['slug'];
                $icon = $catIcons[$slug] ?? '🧋';
                $thumb = $catImages[$slug] ?? 'es-teh-original.jpg';
            ?>
                <a href="<?= e(url('customer/menu.php?kategori=' . urlencode($slug))) ?>" class="category-card reveal">
                    <div class="category-thumb">
                        <img src="<?= e(product_image_url($thumb)) ?>" alt="<?= e($cat['nama_kategori']) ?>">
                    </div>
                    <div class="category-body">
                        <span class="category-chip"><?= $icon ?> <?= (int) $cat['total_produk'] ?> Menu</span>
                        <h3><?= e($cat['nama_kategori']) ?></h3>
                        <p><?= e($cat['deskripsi']) ?></p>
                        <span class="category-link">Lihat Varian &rarr;</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- PRODUK UNGGULAN -->
<section class="section-pad section-warm">
    <div class="container">
        <div class="section-head reveal">
            <div>
                <span class="section-eyebrow">Favorit Pelanggan</span>
                <h2 class="section-title">Minuman Unggulan <?= e(APP_NAME) ?></h2>
            </div>
            <a href="<?= e(url('customer/menu.php')) ?>" class="link-arrow">Lihat Menu Lengkap &rarr;</a>
        </div>

        <div class="product-grid">
            <?php foreach ($featuredProducts as $product): ?>
                <?php
                $hasSizes = (int) $product['has_size_options'] === 1 && !empty($product['harga_jumbo']);
                $hargaReg = (int) $product['harga'];
                $hargaJmb = (int) ($product['harga_jumbo'] ?: $hargaReg);
                ?>
                <article class="product-card reveal" data-product-card>
                    <a href="<?= e(url('customer/detail.php?id=' . (int) $product['id'])) ?>" class="product-media">
                        <img src="<?= e(product_image_url($product['gambar'])) ?>" alt="<?= e($product['nama_produk']) ?>" loading="lazy">
                        <span class="product-cat-badge"><?= e($product['nama_kategori']) ?></span>
                        <?php if ($hasSizes): ?>
                            <span class="product-size-tag">Regular / Jumbo</span>
                        <?php endif; ?>
                    </a>

                    <div class="product-body">
                        <h3 class="product-title">
                            <a href="<?= e(url('customer/detail.php?id=' . (int) $product['id'])) ?>">
                                <?= e($product['nama_produk']) ?>
                            </a>
                        </h3>
                        <p class="product-desc"><?= e($product['deskripsi']) ?></p>

                        <form method="POST" action="<?= e(url('customer/cart_action.php')) ?>" class="product-cart-form js-add-cart">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="qty" value="1">

                            <?php if ($hasSizes): ?>
                                <div class="size-pills" role="group" aria-label="Pilih ukuran">
                                    <label class="size-pill active">
                                        <input type="radio" name="ukuran" value="Regular" data-price="<?= $hargaReg ?>" checked>
                                        <span>Regular</span>
                                    </label>
                                    <label class="size-pill">
                                        <input type="radio" name="ukuran" value="Jumbo" data-price="<?= $hargaJmb ?>">
                                        <span>Jumbo</span>
                                    </label>
                                </div>
                            <?php else: ?>
                                <input type="hidden" name="ukuran" value="Regular">
                                <div class="size-pills single-size">
                                    <span class="size-pill active">Standar Cup</span>
                                </div>
                            <?php endif; ?>

                            <div class="product-footer">
                                <div class="product-price" data-price-display>
                                    <?= e(format_rupiah($hargaReg)) ?>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm btn-add-cart">
                                    + Keranjang
                                </button>
                            </div>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- PROMO & DISKON -->
<section class="section-pad" id="promo">
    <div class="container">
        <div class="promo-banner reveal">
            <div class="promo-content">
                <span class="promo-badge">Promo Spesial Bulan Ini</span>
                <h2>Upgrade Ukuran Jumbo Hanya Tambah Rp3.000!</h2>
                <p>
                    Lebih puas menikmati Es Teh Original, Lemon Tea, hingga Strawberry Cheese Cake dalam cup Jumbo 700ml. Pesan online langsung dari rumah atau ambil cepat di outlet tanpa antre.
                </p>
                <div class="promo-perks">
                    <div class="perk-item">
                        <strong>Es Teh Original</strong>
                        <span>Mulai Rp5.000</span>
                    </div>
                    <div class="perk-item">
                        <strong>Paket Ramean 3 Cup</strong>
                        <span>Hemat s/d 15%</span>
                    </div>
                    <div class="perk-item">
                        <strong>Bebas Antre</strong>
                        <span>Pick-up Cepat</span>
                    </div>
                </div>
                <a href="<?= e(url('customer/menu.php')) ?>" class="btn btn-secondary btn-lg">Ambil Promo Sekarang</a>
            </div>
            <div class="promo-visual">
                <img src="<?= e(product_image_url('lemon-greentea.jpg')) ?>" alt="Promo Lemon Greentea Tehara">
            </div>
        </div>
    </div>
</section>

<!-- INFORMASI TOKO -->
<section class="section-pad section-warm" id="tentang">
    <div class="container">
        <div class="section-head center reveal">
            <div>
                <span class="section-eyebrow">Kenapa Memilih <?= e(APP_NAME) ?>?</span>
                <h2 class="section-title">Racikan Modern, Bahan Asli Berkualitas</h2>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-card reveal">
                <div class="info-icon">🍃</div>
                <h3>Daun Teh Melati Asli</h3>
                <p>Diseduh segar setiap beberapa jam sekali untuk menjaga aroma melati dan rasa teh yang bersih tanpa rasa sepat berlebih.</p>
            </div>
            <div class="info-card reveal">
                <div class="info-icon">🧊</div>
                <h3>Es Kristal Higienis</h3>
                <p>Menggunakan air filtrasi dan es batu kristal food-grade sehingga aman dinikmati setiap hari oleh seluruh keluarga.</p>
            </div>
            <div class="info-card reveal">
                <div class="info-icon">📍</div>
                <h3>Kunjungi Outlet Kami</h3>
                <p><?= e(STORE_ADDRESS) ?><br><strong>Buka:</strong> <?= e(STORE_HOURS) ?><br><strong>WhatsApp:</strong> <?= e(STORE_PHONE) ?></p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
