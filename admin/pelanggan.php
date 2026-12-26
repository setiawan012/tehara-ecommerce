<?php
require_once __DIR__ . '/../config/koneksi.php';
require_admin();

$customers = $pdo->query(
    "SELECT u.id, u.nama, u.email, u.no_hp, u.alamat, u.created_at,
            COUNT(o.id) AS total_pesanan,
            COALESCE(SUM(CASE WHEN o.status != 'dibatalkan' THEN o.total_harga ELSE 0 END), 0) AS total_belanja
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     WHERE u.role = 'customer'
     GROUP BY u.id
     ORDER BY u.created_at DESC"
)->fetchAll();

$adminPageTitle = 'Data Pelanggan';
$adminActive = 'pelanggan';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="panel-card">
    <div class="panel-head">
        <div>
            <h2>Daftar Pelanggan Terdaftar</h2>
            <p>Total <?= count($customers) ?> pelanggan terdaftar di sistem <?= e(APP_NAME) ?>.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama Pelanggan</th>
                    <th>Email</th>
                    <th>No. HP</th>
                    <th>Alamat</th>
                    <th>Total Pesanan</th>
                    <th>Total Belanja</th>
                    <th>Bergabung</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="7" class="text-center muted">Belum ada pelanggan terdaftar.</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $cust): ?>
                        <tr>
                            <td><strong><?= e($cust['nama']) ?></strong></td>
                            <td><?= e($cust['email']) ?></td>
                            <td><?= e($cust['no_hp'] ?: '-') ?></td>
                            <td><?= e($cust['alamat'] ?: '-') ?></td>
                            <td><?= (int) $cust['total_pesanan'] ?> transaksi</td>
                            <td><strong><?= e(format_rupiah($cust['total_belanja'])) ?></strong></td>
                            <td><?= e(date('d M Y', strtotime($cust['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
