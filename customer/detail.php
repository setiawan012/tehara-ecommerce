<?php
require_once __DIR__ . '/../config/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('warning', 'Produk tidak ditemukan.');
    redirect('customer/menu.php');
}

$stmt = $pdo->prepare(
    'SELECT p.*, c.nama_kategori, c.slug AS kategori_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('warning', 'Produk minuman tidak tersedia.');
    redirect('customer/menu.php');
}

// Ambil produk terkait dalam kategori yang sama
$stmtRelated = $pdo->prepare(
    'SELECT p.*, c.nama_kategori
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = :cat_id AND p.id != :id
     ORDER BY p.is_featured DESC, p.id ASC
     LIMIT 3'
);
$stmtRelated->execute([
    ':cat_id' => $product['category_id'],
    ':id'     => $product['id'],
]);
$relatedProducts = $stmtRelated->fetchAll();

$hasSizes = (int) $product['has_size_options'] === 1 && !empty($product['harga_jumbo']);
$hargaReg = (int) $product['harga'];
$hargaJmb = (int) ($product['harga_jumbo'] ?: $hargaReg);
$isAvailable = $product['stok_status'] === 'tersedia';

$pageTitle = $product['nama_produk'];
$activePage = 'menu';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-pad">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Beranda</a>
            <span>/</span>
            <a href="<?= e(url('customer/menu.php')) ?>">Menu</a>
            <span>/</span>
            <a href="<?= e(url('customer/menu.php?kategori=' . urlencode($product['kategori_slug']))) ?>">
                <?= e($product['nama_kategori']) ?>
            </a>
            <span>/</span>
            <strong><?= e($product['nama_produk']) ?></strong>
        </nav>

        <div class="detail-grid reveal" data-product-card>
            <div class="detail-media">
                <img src="<?= e(product_image_url($product['gambar'])) ?>" alt="<?= e($product['nama_produk']) ?>">
                <span class="detail-cat-badge"><?= e($product['nama_kategori']) ?></span>
            </div>

            <div class="detail-info">
                <div class="detail-status-row">
                    <span class="badge <?= $isAvailable ? 'badge-success' : 'badge-danger' ?>">
                        <?= $isAvailable ? 'Tersedia Hari Ini' : 'Stok Sedang Habis' ?>
                    </span>
                    <span class="detail-noncoffee">100% Non-Kopi</span>
                </div>

                <h1><?= e($product['nama_produk']) ?></h1>
                <p class="detail-desc"><?= e($product['deskripsi']) ?></p>

                <div class="detail-price-box">
                    <span class="price-label">Harga Satuan</span>
                    <strong class="detail-price" data-price-display><?= e(format_rupiah($hargaReg)) ?></strong>
                </div>

                <form method="POST" action="<?= e(url('customer/cart_action.php')) ?>" class="detail-form js-add-cart">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

                    <div class="detail-option-group">
                        <span class="option-label">Pilih Ukuran Cup</span>
                        <?php if ($hasSizes): ?>
                            <div class="size-cards">
                                <label class="size-card active">
                                    <input type="radio" name="ukuran" value="Regular" data-price="<?= $hargaReg ?>" checked <?= !$isAvailable ? 'disabled' : '' ?>>
                                    <strong>Regular (500ml)</strong>
                                    <span><?= e(format_rupiah($hargaReg)) ?></span>
                                </label>
                                <label class="size-card">
                                    <input type="radio" name="ukuran" value="Jumbo" data-price="<?= $hargaJmb ?>" <?= !$isAvailable ? 'disabled' : '' ?>>
                                    <strong>Jumbo (700ml)</strong>
                                    <span><?= e(format_rupiah($hargaJmb)) ?></span>
                                </label>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="ukuran" value="Regular">
                            <div class="size-cards">
                                <div class="size-card active">
                                    <strong>Standar Cup (500ml)</strong>
                                    <span><?= e(format_rupiah($hargaReg)) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="detail-option-group">
                        <label for="detailQty" class="option-label">Jumlah Pesanan</label>
                        <div class="detail-qty-row">
                            <div class="qty-stepper" data-qty-stepper>
                                <button type="button" class="qty-btn" data-qty-dec aria-label="Kurangi jumlah">&minus;</button>
                                <input type="number" id="detailQty" name="qty" value="1" min="1" max="50" required <?= !$isAvailable ? 'disabled' : '' ?>>
                                <button type="button" class="qty-btn" data-qty-inc aria-label="Tambah jumlah">+</button>
                            </div>
                            <div class="detail-subtotal">
                                <small>Subtotal</small>
                                <strong data-subtotal-display><?= e(format_rupiah($hargaReg)) ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="detail-actions">
                        <button type="submit" class="btn btn-primary btn-lg btn-add-cart" <?= !$isAvailable ? 'disabled' : '' ?>>
                            <?= $isAvailable ? 'Tambah ke Keranjang' : 'Stok Sedang Habis' ?>
                        </button>
                        <a href="<?= e(url('customer/keranjang.php')) ?>" class="btn btn-outline btn-lg">Lihat Keranjang</a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!empty($relatedProducts)): ?>
            <div class="related-block">
                <div class="section-head reveal">
                    <div>
                        <span class="section-eyebrow">Rekomendasi Serupa</span>
                        <h2 class="section-title">Varian Lain di <?= e($product['nama_kategori']) ?></h2>
                    </div>
                </div>
                <div class="product-grid product-grid-3">
                    <?php foreach ($relatedProducts as $rel): ?>
                        <article class="product-card reveal">
                            <a href="<?= e(url('customer/detail.php?id=' . (int) $rel['id'])) ?>" class="product-media">
                                <img src="<?= e(product_image_url($rel['gambar'])) ?>" alt="<?= e($rel['nama_produk']) ?>" loading="lazy">
                                <span class="product-cat-badge"><?= e($rel['nama_kategori']) ?></span>
                            </a>
                            <div class="product-body">
                                <h3 class="product-title">
                                    <a href="<?= e(url('customer/detail.php?id=' . (int) $rel['id'])) ?>">
                                        <?= e($rel['nama_produk']) ?>
                                    </a>
                                </h3>
                                <p class="product-desc"><?= e($rel['deskripsi']) ?></p>
                                <div class="product-footer">
                                    <div class="product-price"><?= e(format_rupiah($rel['harga'])) ?></div>
                                    <a href="<?= e(url('customer/detail.php?id=' . (int) $rel['id'])) ?>" class="btn btn-primary btn-sm">Pilih Menu</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
