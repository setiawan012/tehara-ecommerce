<?php
require_once __DIR__ . '/../config/koneksi.php';
require_admin();

$allowedStatuses = ['pending', 'diproses', 'siap', 'selesai', 'dibatalkan'];

// Proses ubah status pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    if (!verify_csrf()) {
        set_flash('error', 'Token keamanan tidak valid.');
    } else {
        $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
        $newStatus = trim((string) ($_POST['status'] ?? ''));

        if ($orderId && in_array($newStatus, $allowedStatuses, true)) {
            $upd = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $upd->execute([':status' => $newStatus, ':id' => $orderId]);
            set_flash('success', 'Status pesanan berhasil diperbarui.');
        } else {
            set_flash('error', 'Data status pesanan tidak valid.');
        }
    }
    $qs = !empty($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : '';
    redirect('admin/pesanan.php' . $qs);
}

$filterStatus = trim((string) ($_GET['status'] ?? ''));
$sql = 'SELECT o.*, COALESCE(SUM(od.jumlah), 0) AS total_cup
        FROM orders o
        LEFT JOIN order_details od ON od.order_id = o.id
        WHERE 1=1';
$params = [];

if ($filterStatus !== '' && in_array($filterStatus, $allowedStatuses, true)) {
    $sql .= ' AND o.status = :status';
    $params[':status'] = $filterStatus;
}
$sql .= ' GROUP BY o.id ORDER BY o.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$adminPageTitle = 'Manajemen Pesanan';
$adminActive = 'pesanan';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="panel-card">
    <div class="panel-head panel-head-wrap">
        <div>
            <h2>Daftar Semua Pesanan</h2>
            <p>Pantau pesanan pelanggan yang masuk dan perbarui progres peracikan minuman.</p>
        </div>
    </div>

    <div class="status-filter-tabs">
        <a href="<?= e(url('admin/pesanan.php')) ?>" class="tab-chip <?= $filterStatus === '' ? 'active' : '' ?>">Semua</a>
        <?php foreach ($allowedStatuses as $st): ?>
            <?php $m = order_status_meta($st); ?>
            <a href="<?= e(url('admin/pesanan.php?status=' . urlencode($st))) ?>" class="tab-chip <?= $filterStatus === $st ? 'active' : '' ?>">
                <?= e($m['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode &amp; Waktu</th>
                    <th>Pelanggan</th>
                    <th>Pengambilan &amp; Bayar</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Ubah Status</th>
                    <th>Detail</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center muted">Belum ada pesanan pada filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <?php $meta = order_status_meta($ord['status']); ?>
                        <tr>
                            <td>
                                <strong><?= e($ord['kode_pesanan']) ?></strong>
                                <div class="cell-sub"><?= e(date('d M Y H:i', strtotime($ord['created_at']))) ?></div>
                            </td>
                            <td>
                                <strong><?= e($ord['nama_pelanggan']) ?></strong>
                                <div class="cell-sub"><?= e($ord['no_hp']) ?></div>
                            </td>
                            <td>
                                <?= $ord['tipe_pengambilan'] === 'ambil_di_toko' ? 'Ambil di Toko' : 'Antar Kurir' ?>
                                <div class="cell-sub"><?= e($ord['metode_pembayaran']) ?> &bull; <?= (int) $ord['total_cup'] ?> cup</div>
                            </td>
                            <td><strong><?= e(format_rupiah($ord['total_harga'])) ?></strong></td>
                            <td><span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span></td>
                            <td>
                                <form method="POST" action="" class="inline-status-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>">
                                    <select name="status" aria-label="Ubah status pesanan <?= e($ord['kode_pesanan']) ?>" onchange="this.form.submit()">
                                        <?php foreach ($allowedStatuses as $stOpt): ?>
                                            <?php $optMeta = order_status_meta($stOpt); ?>
                                            <option value="<?= e($stOpt) ?>" <?= $ord['status'] === $stOpt ? 'selected' : '' ?>>
                                                <?= e($optMeta['label']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <a href="<?= e(url('admin/pesanan_detail.php?id=' . (int) $ord['id'])) ?>" class="btn-table">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
