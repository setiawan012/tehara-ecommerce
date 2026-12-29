<?php
require_once __DIR__ . '/../config/koneksi.php';

$kode = trim((string) ($_GET['kode'] ?? ($_SESSION['last_order_code'] ?? '')));
if ($kode === '') {
    redirect('customer/menu.php');
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE kode_pesanan = :kode LIMIT 1');
$stmt->execute([':kode' => $kode]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('warning', 'Pesanan tidak ditemukan.');
    redirect('customer/menu.php');
}

// Keamanan: Hanya pemilik pesanan, pemesan dari sesi yang baru checkout, atau admin yang dapat melihat struk
$user = current_user();
$isOwner = $user && ((int) $order['user_id'] === (int) $user['id'] || $user['role'] === 'admin');
$isRecentGuest = ($_SESSION['last_order_code'] ?? '') === $kode;

if (!$isOwner && !$isRecentGuest) {
    set_flash('error', 'Anda tidak memiliki akses untuk melihat pesanan tersebut.');
    redirect('index.php');
}

$stmtDetails = $pdo->prepare('SELECT * FROM order_details WHERE order_id = :order_id ORDER BY id ASC');
$stmtDetails->execute([':order_id' => $order['id']]);
$details = $stmtDetails->fetchAll();

$statusMeta = order_status_meta($order['status']);

$pageTitle = 'Pesanan Berhasil';
$activePage = 'riwayat';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-pad">
    <div class="container">
        <div class="receipt-card reveal">
            <div class="receipt-head">
                <div class="success-check" aria-hidden="true">&#10003;</div>
                <span class="section-eyebrow">Pesanan Diterima</span>
                <h1>Terima Kasih, <?= e($order['nama_pelanggan']) ?>!</h1>
                <p>Pesanan minuman Anda telah tercatat dan sedang menunggu konfirmasi dari barista kami.</p>
                <div class="receipt-code">
                    <span>Kode Pesanan</span>
                    <strong><?= e($order['kode_pesanan']) ?></strong>
                </div>
            </div>

            <div class="receipt-meta-grid">
                <div>
                    <small>Status Pesanan</small>
                    <span class="badge <?= e($statusMeta['class']) ?>"><?= e($statusMeta['label']) ?></span>
                </div>
                <div>
                    <small>Metode Pembayaran</small>
                    <strong><?= e($order['metode_pembayaran']) ?></strong>
                </div>
                <div>
                    <small>Tipe Pengambilan</small>
                    <strong><?= $order['tipe_pengambilan'] === 'ambil_di_toko' ? 'Ambil di Toko' : 'Antar Kurir' ?></strong>
                </div>
                <div>
                    <small>No. Telepon</small>
                    <strong><?= e($order['no_hp']) ?></strong>
                </div>
            </div>

            <div class="receipt-address">
                <small>Lokasi / Alamat:</small>
                <p><?= e($order['alamat']) ?></p>
                <?php if (!empty($order['catatan'])): ?>
                    <small>Catatan:</small>
                    <p><?= e($order['catatan']) ?></p>
                <?php endif; ?>
            </div>

            <div class="receipt-items">
                <h2>Rincian Minuman</h2>
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Ukuran</th>
                            <th>Qty</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $item): ?>
                            <tr>
                                <td>
                                    <strong><?= e($item['nama_produk_snapshot']) ?></strong>
                                    <div class="muted-small"><?= e(format_rupiah($item['harga_satuan'])) ?> / cup</div>
                                </td>
                                <td><?= e($item['ukuran']) ?></td>
                                <td><?= (int) $item['jumlah'] ?></td>
                                <td class="text-right"><strong><?= e(format_rupiah($item['subtotal'])) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total Pembayaran</th>
                            <th class="text-right total-highlight"><?= e(format_rupiah($order['total_harga'])) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="receipt-actions">
                <a href="<?= e(url('customer/menu.php')) ?>" class="btn btn-primary">Pesan Minuman Lagi</a>
                <?php if (is_logged_in()): ?>
                    <a href="<?= e(url('customer/riwayat.php')) ?>" class="btn btn-outline">Lihat Riwayat Pesanan</a>
                <?php else: ?>
                    <a href="<?= e(url('index.php')) ?>" class="btn btn-outline">Kembali ke Beranda</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
