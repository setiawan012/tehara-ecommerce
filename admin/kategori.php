<?php
require_once __DIR__ . '/../config/koneksi.php';
require_admin();

$errors = [];
$editCat = null;

// Jika sedang mode edit (?edit=ID)
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $st = $pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
    $st->execute([':id' => $editId]);
    $editCat = $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $act = trim((string) ($_POST['action'] ?? ''));

        if ($act === 'create' || $act === 'update') {
            $nama = trim((string) ($_POST['nama_kategori'] ?? ''));
            $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

            if (mb_strlen($nama) < 3) {
                $errors[] = 'Nama kategori minimal 3 karakter.';
            }
            if (stripos($nama, 'kopi') !== false || stripos($nama, 'coffee') !== false) {
                $errors[] = 'Kategori kopi tidak diperbolehkan sesuai konsep kedai minuman non-kopi.';
            }

            if (empty($errors)) {
                $slug = slugify($nama);
                if ($act === 'create') {
                    $chk = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug LIMIT 1');
                    $chk->execute([':slug' => $slug]);
                    if ($chk->fetch()) {
                        $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
                    }
                    $ins = $pdo->prepare('INSERT INTO categories (nama_kategori, slug, deskripsi) VALUES (:nama, :slug, :desk)');
                    $ins->execute([':nama' => $nama, ':slug' => $slug, ':desk' => $deskripsi]);
                    set_flash('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
                    redirect('admin/kategori.php');
                } else {
                    $catId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                    if ($catId) {
                        $upd = $pdo->prepare('UPDATE categories SET nama_kategori = :nama, slug = :slug, deskripsi = :desk WHERE id = :id');
                        $upd->execute([':nama' => $nama, ':slug' => $slug, ':desk' => $deskripsi, ':id' => $catId]);
                        set_flash('success', 'Kategori "' . $nama . '" berhasil diperbarui.');
                        redirect('admin/kategori.php');
                    }
                }
            }
        } elseif ($act === 'delete') {
            $catId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($catId) {
                $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
                $cntStmt->execute([':id' => $catId]);
                $usedCount = (int) $cntStmt->fetchColumn();

                if ($usedCount > 0) {
                    set_flash('error', 'Kategori tidak dapat dihapus karena masih memiliki ' . $usedCount . ' produk terkait.');
                } else {
                    $del = $pdo->prepare('DELETE FROM categories WHERE id = :id');
                    $del->execute([':id' => $catId]);
                    set_flash('success', 'Kategori berhasil dihapus.');
                }
                redirect('admin/kategori.php');
            }
        }
    }
}

$categories = $pdo->query(
    'SELECT c.*, COUNT(p.id) AS total_produk
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.id ASC'
)->fetchAll();

$adminPageTitle = 'Manajemen Kategori';
$adminActive = 'kategori';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="dashboard-split dashboard-split-reverse">
    <section class="panel-card">
        <div class="panel-head">
            <div>
                <h2>Daftar Kategori Minuman</h2>
                <p>Kelola kelompok minuman non-kopi yang tampil di menu pelanggan.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th>Slug</th>
                        <th>Jumlah Produk</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr><td colspan="4" class="text-center muted">Belum ada kategori.</td></tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <strong><?= e($cat['nama_kategori']) ?></strong>
                                    <?php if (!empty($cat['deskripsi'])): ?>
                                        <div class="cell-sub"><?= e($cat['deskripsi']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= e($cat['slug']) ?></code></td>
                                <td><strong><?= (int) $cat['total_produk'] ?></strong> menu</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(url('admin/kategori.php?edit=' . (int) $cat['id'])) ?>" class="btn-table">Edit</a>
                                        <form method="POST" action="" onsubmit="return confirm('Hapus kategori <?= e($cat['nama_kategori']) ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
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
    </section>

    <aside class="panel-card">
        <div class="panel-head">
            <div>
                <h2><?= $editCat ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h2>
                <p><?= $editCat ? 'Perbarui nama dan deskripsi kategori.' : 'Tambahkan kategori non-kopi baru.' ?></p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="admin-alert admin-alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="admin-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $editCat ? 'update' : 'create' ?>">
            <?php if ($editCat): ?>
                <input type="hidden" name="id" value="<?= (int) $editCat['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="nama_kategori">Nama Kategori *</label>
                <input type="text" id="nama_kategori" name="nama_kategori" value="<?= e($editCat['nama_kategori'] ?? '') ?>" placeholder="Contoh: Fruit Squash Series" required>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi Singkat</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Penjelasan singkat kategori minuman..."><?= e($editCat['deskripsi'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-admin-primary"><?= $editCat ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
                <?php if ($editCat): ?>
                    <a href="<?= e(url('admin/kategori.php')) ?>" class="btn-admin-outline">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </aside>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
