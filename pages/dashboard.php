<?php
require_once __DIR__ . '/../config/koneksi.php';

$adminPageTitle = 'Ringkasan Penjualan';
$adminActive = 'dashboard';
require_once __DIR__ . '/../includes/admin_header.php';

// Statistik utama dashboard
$totalProduk = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalPesanan = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalPelanggan = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalPendapatan = (int) $pdo->query("SELECT COALESCE(SUM(total_harga), 0) FROM orders WHERE status != 'dibatalkan'")->fetchColumn();
$pesananPending = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'diproses')")->fetchColumn();

// Pesanan terbaru
$recentOrders = $pdo->query(
    'SELECT o.*, COALESCE(SUM(od.jumlah), 0) AS total_cup
     FROM orders o
     LEFT JOIN order_details od ON od.order_id = o.id
     GROUP BY o.id
     ORDER BY o.created_at DESC
     LIMIT 6'
)->fetchAll();

// Ringkasan per kategori
$categoryStats = $pdo->query(
    'SELECT c.nama_kategori, COUNT(p.id) AS jumlah_produk
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.id ASC'
)->fetchAll();
?>

<section class="stats-grid">
    <article class="stat-card stat-card-orange">
        <div class="stat-card-top">
            <span class="stat-label">Total Pendapatan</span>
            <span class="stat-icon">💰</span>
        </div>
        <strong class="stat-value"><?= e(format_rupiah($totalPendapatan)) ?></strong>
        <small class="stat-sub">Dari transaksi aktif &amp; selesai</small>
    </article>

    <article class="stat-card stat-card-yellow">
        <div class="stat-card-top">
            <span class="stat-label">Total Pesanan</span>
            <span class="stat-icon">🧾</span>
        </div>
        <strong class="stat-value"><?= (int) $totalPesanan ?></strong>
        <small class="stat-sub"><?= (int) $pesananPending ?> perlu diproses</small>
    </article>

    <article class="stat-card">
        <div class="stat-card-top">
            <span class="stat-label">Total Produk</span>
            <span class="stat-icon">🧋</span>
        </div>
        <strong class="stat-value"><?= (int) $totalProduk ?></strong>
        <small class="stat-sub">Varian non-kopi aktif</small>
    </article>

    <article class="stat-card">
        <div class="stat-card-top">
            <span class="stat-label">Total Pelanggan</span>
            <span class="stat-icon">👥</span>
        </div>
        <strong class="stat-value"><?= (int) $totalPelanggan ?></strong>
        <small class="stat-sub">Akun terdaftar</small>
    </article>
</section>

<div class="dashboard-split">
    <section class="panel-card">
        <div class="panel-head">
            <div>
                <h2>Pesanan Terbaru</h2>
                <p>Transaksi masuk yang perlu dipantau atau diperbarui statusnya.</p>
            </div>
            <a href="<?= e(url('admin/pesanan.php')) ?>" class="btn-admin-outline">Kelola Semua</a>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Cup</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="6" class="text-center muted">Belum ada pesanan masuk.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $ord): ?>
                            <?php $meta = order_status_meta($ord['status']); ?>
                            <tr>
                                <td><strong><?= e($ord['kode_pesanan']) ?></strong></td>
                                <td>
                                    <?= e($ord['nama_pelanggan']) ?>
                                    <div class="cell-sub"><?= e($ord['metode_pembayaran']) ?></div>
                                </td>
                                <td><?= (int) $ord['total_cup'] ?> cup</td>
                                <td><strong><?= e(format_rupiah($ord['total_harga'])) ?></strong></td>
                                <td><span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span></td>
                                <td>
                                    <a href="<?= e(url('admin/pesanan_detail.php?id=' . (int) $ord['id'])) ?>" class="btn-table">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <aside class="panel-card">
        <div class="panel-head">
            <div>
                <h2>Ringkasan Kategori</h2>
                <p>Distribusi menu non-kopi <?= e(APP_NAME) ?>.</p>
            </div>
            <a href="<?= e(url('admin/kategori.php')) ?>" class="btn-admin-outline">Kelola</a>
        </div>

        <div class="cat-summary-list">
            <?php foreach ($categoryStats as $cs): ?>
                <div class="cat-summary-item">
                    <span><?= e($cs['nama_kategori']) ?></span>
                    <strong><?= (int) $cs['jumlah_produk'] ?> Produk</strong>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="quick-actions-box">
            <h3>Aksi Cepat</h3>
            <div class="quick-actions-grid">
                <a href="<?= e(url('pages/tambah.php')) ?>" class="btn-admin-primary">+ Tambah Minuman</a>
                <a href="<?= e(url('pages/produk.php')) ?>" class="btn-admin-outline">Daftar Produk</a>
                <a href="<?= e(url('admin/pesanan.php')) ?>" class="btn-admin-outline">Proses Pesanan</a>
            </div>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
