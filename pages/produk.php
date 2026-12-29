<?php
require_once __DIR__ . '/../config/koneksi.php';

$adminPageTitle = 'Manajemen Produk';
$adminActive = 'produk';
require_once __DIR__ . '/../includes/admin_header.php';

$search = trim((string) ($_GET['q'] ?? ''));
$catFilter = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT);

$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY id ASC')->fetchAll();

$sql = 'SELECT p.*, c.nama_kategori
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        WHERE 1=1';
$params = [];

if ($catFilter) {
    $sql .= ' AND p.category_id = :cat';
    $params[':cat'] = $catFilter;
}
if ($search !== '') {
    $sql .= ' AND (p.nama_produk LIKE :q1 OR p.deskripsi LIKE :q2)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
$sql .= ' ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="panel-card">
    <div class="panel-head panel-head-wrap">
        <div>
            <h2>Daftar Produk Minuman</h2>
            <p>Kelola menu Tea Series, Milk Series, dan Premium Series.</p>
        </div>
        <a href="<?= e(url('pages/tambah.php')) ?>" class="btn-admin-primary">+ Tambah Produk Baru</a>
    </div>

    <form method="GET" action="" class="admin-filter-bar">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama minuman..." aria-label="Cari produk">
        <select name="kategori" aria-label="Filter kategori">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $catFilter === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-admin-outline">Filter</button>
        <?php if ($search !== '' || $catFilter): ?>
            <a href="<?= e(url('pages/produk.php')) ?>" class="btn-table">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga Regular</th>
                    <th>Harga Jumbo</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="7" class="text-center muted">Tidak ada produk yang sesuai.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td>
                                <img src="<?= e(product_image_url($prod['gambar'])) ?>" alt="<?= e($prod['nama_produk']) ?>" class="table-thumb">
                            </td>
                            <td>
                                <strong><?= e($prod['nama_produk']) ?></strong>
                                <?php if ((int) $prod['is_featured'] === 1): ?>
                                    <span class="badge badge-warning">Unggulan</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($prod['nama_kategori']) ?></td>
                            <td><strong><?= e(format_rupiah($prod['harga'])) ?></strong></td>
                            <td>
                                <?php if ((int) $prod['has_size_options'] === 1 && !empty($prod['harga_jumbo'])): ?>
                                    <?= e(format_rupiah($prod['harga_jumbo'])) ?>
                                <?php else: ?>
                                    <span class="muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $prod['stok_status'] === 'tersedia' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $prod['stok_status'] === 'tersedia' ? 'Tersedia' : 'Habis' ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= e(url('pages/edit.php?id=' . (int) $prod['id'])) ?>" class="btn-table">Edit</a>
                                    <form method="POST" action="<?= e(url('pages/hapus.php')) ?>" onsubmit="return confirm('Yakin ingin menghapus produk <?= e($prod['nama_produk']) ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $prod['id'] ?>">
                                        <button type="submit" class="btn-table btn-table-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
