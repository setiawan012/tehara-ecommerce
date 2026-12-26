<?php
require_once __DIR__ . '/../config/koneksi.php';
require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'Pesanan tidak ditemukan.');
    redirect('admin/pesanan.php');
}

$allowedStatuses = ['pending', 'diproses', 'siap', 'selesai', 'dibatalkan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    if (!verify_csrf()) {
        set_flash('error', 'Token keamanan tidak valid.');
    } else {
        $newStatus = trim((string) ($_POST['status'] ?? ''));
        if (in_array($newStatus, $allowedStatuses, true)) {
            $upd = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $upd->execute([':status' => $newStatus, ':id' => $id]);
            set_flash('success', 'Status pesanan berhasil diperbarui.');
        }
    }
    redirect('admin/pesanan_detail.php?id=' . $id);
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Data pesanan tidak ditemukan.');
    redirect('admin/pesanan.php');
}

$stmtItems = $pdo->prepare('SELECT * FROM order_details WHERE order_id = :order_id ORDER BY id ASC');
$stmtItems->execute([':order_id' => $id]);
$items = $stmtItems->fetchAll();

$meta = order_status_meta($order['status']);

$adminPageTitle = 'Detail Pesanan ' . $order['kode_pesanan'];
$adminActive = 'pesanan';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="panel-card panel-narrow">
    <div class="panel-head">
        <div>
            <h2>Kode: <?= e($order['kode_pesanan']) ?></h2>
            <p>Tanggal pesan: <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?> WIB</p>
        </div>
        <a href="<?= e(url('admin/pesanan.php')) ?>" class="btn-admin-outline">&larr; Kembali</a>
    </div>

    <div class="detail-meta-cards">
        <div class="meta-box">
            <small>Pelanggan</small>
            <strong><?= e($order['nama_pelanggan']) ?></strong>
            <span><?= e($order['no_hp']) ?></span>
        </div>
        <div class="meta-box">
            <small>Pengambilan &amp; Pembayaran</small>
            <strong><?= $order['tipe_pengambilan'] === 'ambil_di_toko' ? 'Ambil di Toko' : 'Antar Kurir' ?></strong>
            <span><?= e($order['metode_pembayaran']) ?></span>
        </div>
        <div class="meta-box">
            <small>Status Saat Ini</small>
            <div><span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span></div>
        </div>
    </div>

    <div class="meta-address-box">
        <p><strong>Alamat / Lokasi:</strong> <?= e($order['alamat']) ?></p>
        <?php if (!empty($order['catatan'])): ?>
            <p><strong>Catatan Pelanggan:</strong> <?= e($order['catatan']) ?></p>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Ukuran</th>
                    <th>Harga Satuan</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><strong><?= e($it['nama_produk_snapshot']) ?></strong></td>
                        <td><?= e($it['ukuran']) ?></td>
                        <td><?= e(format_rupiah($it['harga_satuan'])) ?></td>
                        <td><?= (int) $it['jumlah'] ?></td>
                        <td><strong><?= e(format_rupiah($it['subtotal'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4">Total Tagihan</th>
                    <th><strong><?= e(format_rupiah($order['total_harga'])) ?></strong></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <form method="POST" action="" class="status-update-bar">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update_status">
        <label for="statusSelect">Perbarui Status Pesanan:</label>
        <select id="statusSelect" name="status">
            <?php foreach ($allowedStatuses as $st): ?>
                <?php $stMeta = order_status_meta($st); ?>
                <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>>
                    <?= e($stMeta['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-admin-primary">Simpan Status</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
