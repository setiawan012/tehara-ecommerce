<?php
require_once __DIR__ . '/../config/koneksi.php';

$cart = get_cart();
$totalItems = cart_count();
$totalHarga = cart_total();

$pageTitle = 'Keranjang Belanja';
$activePage = 'keranjang';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow">Pesanan Anda</span>
        <h1>Keranjang Belanja</h1>
        <p>Periksa kembali varian minuman, ukuran cup, dan jumlah sebelum melanjutkan ke checkout.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php if (empty($cart)): ?>
            <div class="empty-state reveal">
                <div class="empty-icon">🧋</div>
                <h2>Keranjang Anda Masih Kosong</h2>
                <p>Yuk pilih minuman segar favoritmu dari Tea Series, Milk Series, atau Premium Series kami!</p>
                <a href="<?= e(url('customer/menu.php')) ?>" class="btn btn-primary btn-lg">Jelajahi Menu Sekarang</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-items-col">
                    <div class="cart-card reveal">
                        <div class="cart-card-head">
                            <h2>Daftar Minuman (<?= (int) $totalItems ?> Gelas)</h2>
                            <form method="POST" action="<?= e(url('customer/cart_action.php')) ?>" onsubmit="return confirm('Kosongkan seluruh keranjang?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="clear">
                                <button type="submit" class="btn-text-danger">Kosongkan Keranjang</button>
                            </form>
                        </div>

                        <div class="cart-list">
                            <?php foreach ($cart as $item): ?>
                                <?php $subtotal = ((int) $item['harga']) * ((int) $item['qty']); ?>
                                <div class="cart-item">
                                    <a href="<?= e(url('customer/detail.php?id=' . (int) $item['product_id'])) ?>" class="cart-item-img">
                                        <img src="<?= e(product_image_url($item['gambar'])) ?>" alt="<?= e($item['nama_produk']) ?>">
                                    </a>

                                    <div class="cart-item-info">
                                        <h3>
                                            <a href="<?= e(url('customer/detail.php?id=' . (int) $item['product_id'])) ?>">
                                                <?= e($item['nama_produk']) ?>
                                            </a>
                                        </h3>
                                        <div class="cart-item-meta">
                                            <span class="badge badge-primary"><?= e($item['ukuran']) ?></span>
                                            <span class="unit-price"><?= e(format_rupiah($item['harga'])) ?> / cup</span>
                                        </div>
                                    </div>

                                    <div class="cart-item-qty">
                                        <form method="POST" action="<?= e(url('customer/cart_action.php')) ?>" class="cart-qty-form">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="key" value="<?= e($item['key']) ?>">

                                            <div class="qty-stepper qty-stepper-sm">
                                                <button type="submit" name="qty" value="<?= max(0, (int) $item['qty'] - 1) ?>" class="qty-btn" aria-label="Kurangi jumlah">&minus;</button>
                                                <input type="number" name="qty_display" value="<?= (int) $item['qty'] ?>" min="1" max="50" readonly aria-label="Jumlah">
                                                <button type="submit" name="qty" value="<?= min(50, (int) $item['qty'] + 1) ?>" class="qty-btn" aria-label="Tambah jumlah">+</button>
                                            </div>
                                        </form>
                                    </div>

                                    <div class="cart-item-subtotal">
                                        <strong><?= e(format_rupiah($subtotal)) ?></strong>
                                    </div>

                                    <div class="cart-item-remove">
                                        <form method="POST" action="<?= e(url('customer/cart_action.php')) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="key" value="<?= e($item['key']) ?>">
                                            <button type="submit" class="btn-icon-remove" aria-label="Hapus <?= e($item['nama_produk']) ?>" title="Hapus item">&times;</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <a href="<?= e(url('customer/menu.php')) ?>" class="btn btn-outline">&larr; Tambah Minuman Lainnya</a>
                </div>

                <aside class="cart-summary-col">
                    <div class="summary-card reveal">
                        <h2>Ringkasan Belanja</h2>
                        <div class="summary-rows">
                            <div class="summary-row">
                                <span>Total Item</span>
                                <strong><?= (int) $totalItems ?> Cup</strong>
                            </div>
                            <div class="summary-row">
                                <span>Subtotal Minuman</span>
                                <strong><?= e(format_rupiah($totalHarga)) ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Biaya Kemasan</span>
                                <span class="text-success">Gratis</span>
                            </div>
                        </div>

                        <div class="summary-total">
                            <span>Total Pembayaran</span>
                            <strong><?= e(format_rupiah($totalHarga)) ?></strong>
                        </div>

                        <a href="<?= e(url('customer/checkout.php')) ?>" class="btn btn-primary btn-block btn-lg">
                            Lanjut ke Checkout &rarr;
                        </a>
                        <p class="summary-note">Harga sudah termasuk es kristal higienis &amp; cup food-grade.</p>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
