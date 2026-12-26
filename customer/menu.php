<?php
require_once __DIR__ . '/../config/koneksi.php';

$selectedKategori = trim((string) ($_GET['kategori'] ?? ''));
$searchQuery      = trim((string) ($_GET['q'] ?? ''));
$sortBy           = trim((string) ($_GET['urut'] ?? 'terbaru'));

// Ambil daftar kategori untuk filter tab
$categories = $pdo->query('SELECT id, nama_kategori, slug FROM categories ORDER BY id ASC')->fetchAll();

// Bangun query produk secara aman dengan Prepared Statement
$sql = 'SELECT p.*, c.nama_kategori, c.slug AS kategori_slug
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        WHERE 1=1';
$params = [];

if ($selectedKategori !== '') {
    $sql .= ' AND c.slug = :kategori';
    $params[':kategori'] = $selectedKategori;
}

if ($searchQuery !== '') {
    $sql .= ' AND (p.nama_produk LIKE :q1 OR p.deskripsi LIKE :q2 OR c.nama_kategori LIKE :q3)';
    $like = '%' . $searchQuery . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}

$orderClause = match ($sortBy) {
    'termurah' => ' ORDER BY p.harga ASC, p.id ASC',
    'termahal' => ' ORDER BY p.harga DESC, p.id ASC',
    'nama'     => ' ORDER BY p.nama_produk ASC',
    default    => ' ORDER BY p.is_featured DESC, p.id ASC',
};

$stmt = $pdo->prepare($sql . $orderClause);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Menu Minuman';
$activePage = 'menu';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow">100% Non-Kopi Segar</span>
        <h1>Daftar Menu <?= e(APP_NAME) ?></h1>
        <p>Pilih dari Tea Series yang menyegarkan, Milk Series yang lembut, hingga Premium Series dengan topping istimewa.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <!-- Toolbar Filter & Pencarian -->
        <div class="menu-toolbar reveal">
            <div class="category-tabs" role="tablist" aria-label="Filter kategori minuman">
                <a href="<?= e(url('customer/menu.php' . ($searchQuery !== '' ? '?q=' . urlencode($searchQuery) : ''))) ?>"
                   class="tab-pill <?= $selectedKategori === '' ? 'active' : '' ?>">
                    Semua Menu
                </a>
                <?php foreach ($categories as $cat): ?>
                    <?php
                    $href = 'customer/menu.php?kategori=' . urlencode($cat['slug']);
                    if ($searchQuery !== '') {
                        $href .= '&q=' . urlencode($searchQuery);
                    }
                    if ($sortBy !== 'terbaru') {
                        $href .= '&urut=' . urlencode($sortBy);
                    }
                    ?>
                    <a href="<?= e(url($href)) ?>"
                       class="tab-pill <?= $selectedKategori === $cat['slug'] ? 'active' : '' ?>">
                        <?= e($cat['nama_kategori']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="<?= e(url('customer/menu.php')) ?>" class="menu-search-form">
                <?php if ($selectedKategori !== ''): ?>
                    <input type="hidden" name="kategori" value="<?= e($selectedKategori) ?>">
                <?php endif; ?>
                <div class="search-input-wrap">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Cari es teh, lemon, matcha..." aria-label="Cari produk minuman">
                </div>

                <select name="urut" aria-label="Urutkan menu" onchange="this.form.submit()">
                    <option value="terbaru" <?= $sortBy === 'terbaru' ? 'selected' : '' ?>>Rekomendasi</option>
                    <option value="termurah" <?= $sortBy === 'termurah' ? 'selected' : '' ?>>Harga Termurah</option>
                    <option value="termahal" <?= $sortBy === 'termahal' ? 'selected' : '' ?>>Harga Termahal</option>
                    <option value="nama" <?= $sortBy === 'nama' ? 'selected' : '' ?>>Nama A - Z</option>
                </select>

                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            </form>
        </div>

        <?php if ($searchQuery !== '' || $selectedKategori !== ''): ?>
            <div class="filter-summary">
                <span>Menampilkan <strong><?= count($products) ?></strong> minuman
                    <?php if ($searchQuery !== ''): ?>untuk kata kunci "<strong><?= e($searchQuery) ?></strong>"<?php endif; ?>
                </span>
                <a href="<?= e(url('customer/menu.php')) ?>" class="reset-filter">Reset Filter</a>
            </div>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <div class="empty-state reveal">
                <div class="empty-icon">🍹</div>
                <h2>Minuman Tidak Ditemukan</h2>
                <p>Maaf, tidak ada menu yang cocok dengan pencarian Anda. Coba kata kunci lain atau lihat seluruh menu kami.</p>
                <a href="<?= e(url('customer/menu.php')) ?>" class="btn btn-primary">Lihat Semua Menu</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <?php
                    $hasSizes = (int) $product['has_size_options'] === 1 && !empty($product['harga_jumbo']);
                    $hargaReg = (int) $product['harga'];
                    $hargaJmb = (int) ($product['harga_jumbo'] ?: $hargaReg);
                    $isAvailable = $product['stok_status'] === 'tersedia';
                    ?>
                    <article class="product-card reveal <?= !$isAvailable ? 'is-soldout' : '' ?>" data-product-card>
                        <a href="<?= e(url('customer/detail.php?id=' . (int) $product['id'])) ?>" class="product-media">
                            <img src="<?= e(product_image_url($product['gambar'])) ?>" alt="<?= e($product['nama_produk']) ?>" loading="lazy">
                            <span class="product-cat-badge"><?= e($product['nama_kategori']) ?></span>
                            <?php if (!$isAvailable): ?>
                                <span class="soldout-overlay">Stok Habis</span>
                            <?php elseif ($hasSizes): ?>
                                <span class="product-size-tag">Regular / Jumbo</span>
                            <?php endif; ?>
                        </a>

                        <div class="product-body">
                            <h2 class="product-title">
                                <a href="<?= e(url('customer/detail.php?id=' . (int) $product['id'])) ?>">
                                    <?= e($product['nama_produk']) ?>
                                </a>
                            </h2>
                            <p class="product-desc"><?= e($product['deskripsi']) ?></p>

                            <form method="POST" action="<?= e(url('customer/cart_action.php')) ?>" class="product-cart-form js-add-cart">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="qty" value="1">

                                <?php if ($hasSizes): ?>
                                    <div class="size-pills" role="group" aria-label="Pilih ukuran">
                                        <label class="size-pill active">
                                            <input type="radio" name="ukuran" value="Regular" data-price="<?= $hargaReg ?>" checked <?= !$isAvailable ? 'disabled' : '' ?>>
                                            <span>Regular</span>
                                        </label>
                                        <label class="size-pill">
                                            <input type="radio" name="ukuran" value="Jumbo" data-price="<?= $hargaJmb ?>" <?= !$isAvailable ? 'disabled' : '' ?>>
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
                                    <div class="product-card-actions">
                                        <a href="<?= e(url('customer/detail.php?id=' . (int) $product['id'])) ?>" class="btn btn-ghost btn-sm">Detail</a>
                                        <button type="submit" class="btn btn-primary btn-sm btn-add-cart" <?= !$isAvailable ? 'disabled' : '' ?>>
                                            <?= $isAvailable ? '+ Keranjang' : 'Habis' ?>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
