<?php
require_once __DIR__ . '/../config/koneksi.php';

require_login('customer/riwayat.php');

$user = current_user();
$stmt = $pdo->prepare(
    'SELECT o.*, COUNT(od.id) AS jumlah_varian, COALESCE(SUM(od.jumlah), 0) AS total_cup
     FROM orders o
     LEFT JOIN order_details od ON od.order_id = o.id
     WHERE o.user_id = :user_id
     GROUP BY o.id
     ORDER BY o.created_at DESC'
);
$stmt->execute([':user_id' => (int) $user['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'Riwayat Pesanan Saya';
$activePage = 'riwayat';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow">Akun Pelanggan</span>
        <h1>Riwayat Pesanan Saya</h1>
        <p>Pantau status minuman pesanan Anda secara langsung dari halaman ini.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php if (empty($orders)): ?>
            <div class="empty-state reveal">
                <div class="empty-icon">🧾</div>
                <h2>Belum Ada Pesanan</h2>
                <p>Anda belum pernah melakukan pemesanan. Yuk pesan es teh atau milk tea favorit Anda sekarang!</p>
                <a href="<?= e(url('customer/menu.php')) ?>" class="btn btn-primary">Mulai Pesan Minuman</a>
            </div>
        <?php else: ?>
            <div class="orders-history-grid">
                <?php foreach ($orders as $ord): ?>
                    <?php $meta = order_status_meta($ord['status']); ?>
                    <article class="history-card reveal">
                        <div class="history-head">
                            <div>
                                <span class="order-code"><?= e($ord['kode_pesanan']) ?></span>
                                <small class="order-date"><?= e(date('d M Y, H:i', strtotime($ord['created_at']))) ?> WIB</small>
                            </div>
                            <span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span>
                        </div>
                        <div class="history-body">
                            <p><strong>Total Cup:</strong> <?= (int) $ord['total_cup'] ?> gelas (<?= (int) $ord['jumlah_varian'] ?> varian)</p>
                            <p><strong>Pengambilan:</strong> <?= $ord['tipe_pengambilan'] === 'ambil_di_toko' ? 'Ambil di Toko' : 'Antar Kurir' ?></p>
                            <p><strong>Pembayaran:</strong> <?= e($ord['metode_pembayaran']) ?></p>
                        </div>
                        <div class="history-foot">
                            <strong class="history-total"><?= e(format_rupiah($ord['total_harga'])) ?></strong>
                            <a href="<?= e(url('customer/sukses.php?kode=' . urlencode($ord['kode_pesanan']))) ?>" class="btn btn-outline btn-sm">Lihat Struk</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
