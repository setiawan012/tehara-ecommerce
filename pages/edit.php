<?php
require_once __DIR__ . '/../config/koneksi.php';
require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'ID produk tidak valid.');
    redirect('pages/produk.php');
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Produk tidak ditemukan.');
    redirect('pages/produk.php');
}

$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY id ASC')->fetchAll();
$errors = [];

$form = [
    'category_id'      => (int) $product['category_id'],
    'nama_produk'      => $product['nama_produk'],
    'deskripsi'        => $product['deskripsi'],
    'harga'            => (int) $product['harga'],
    'harga_jumbo'      => $product['harga_jumbo'] ? (int) $product['harga_jumbo'] : '',
    'has_size_options' => (int) $product['has_size_options'],
    'is_featured'      => (int) $product['is_featured'],
    'stok_status'      => $product['stok_status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $form['category_id']      = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
        $form['nama_produk']      = trim((string) ($_POST['nama_produk'] ?? ''));
        $form['deskripsi']        = trim((string) ($_POST['deskripsi'] ?? ''));
        $form['harga']            = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_INT);
        $form['has_size_options'] = isset($_POST['has_size_options']) ? 1 : 0;
        $form['harga_jumbo']      = filter_input(INPUT_POST, 'harga_jumbo', FILTER_VALIDATE_INT);
        $form['is_featured']      = isset($_POST['is_featured']) ? 1 : 0;
        $form['stok_status']      = ($_POST['stok_status'] ?? 'tersedia') === 'habis' ? 'habis' : 'tersedia';

        if (!$form['category_id']) {
            $errors[] = 'Kategori wajib dipilih.';
        }
        if (mb_strlen($form['nama_produk']) < 3) {
            $errors[] = 'Nama produk minimal 3 karakter.';
        }
        if (mb_strlen($form['deskripsi']) < 10) {
            $errors[] = 'Deskripsi produk minimal 10 karakter.';
        }
        if ($form['harga'] === false || $form['harga'] < 1000) {
            $errors[] = 'Harga Regular minimal Rp1.000.';
        }
        if ($form['has_size_options'] === 1) {
            if ($form['harga_jumbo'] === false || $form['harga_jumbo'] < $form['harga']) {
                $errors[] = 'Harga Jumbo harus lebih besar atau sama dengan harga Regular.';
            }
        } else {
            $form['harga_jumbo'] = null;
        }

        $gambarBaru = $product['gambar'];
        if (empty($errors) && isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_product_image($_FILES['gambar'], $product['gambar']);
            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            } else {
                $gambarBaru = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $stmtUpd = $pdo->prepare(
                'UPDATE products
                 SET category_id = :cat_id,
                     nama_produk = :nama,
                     deskripsi = :deskripsi,
                     harga = :harga,
                     harga_jumbo = :harga_jumbo,
                     has_size_options = :has_size,
                     gambar = :gambar,
                     is_featured = :featured,
                     stok_status = :stok
                 WHERE id = :id'
            );
            $stmtUpd->execute([
                ':cat_id'      => $form['category_id'],
                ':nama'        => $form['nama_produk'],
                ':deskripsi'   => $form['deskripsi'],
                ':harga'       => $form['harga'],
                ':harga_jumbo' => $form['harga_jumbo'],
                ':has_size'    => $form['has_size_options'],
                ':gambar'      => $gambarBaru,
                ':featured'    => $form['is_featured'],
                ':stok'        => $form['stok_status'],
                ':id'          => (int) $product['id'],
            ]);

            set_flash('success', 'Perubahan produk "' . $form['nama_produk'] . '" berhasil disimpan.');
            redirect('pages/produk.php');
        }
    }
}

$adminPageTitle = 'Edit Produk: ' . $product['nama_produk'];
$adminActive = 'produk';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="panel-card panel-narrow">
    <div class="panel-head">
        <div>
            <h2>Edit Produk Minuman</h2>
            <p>Perbarui informasi harga, ukuran, kategori, atau foto produk.</p>
        </div>
        <a href="<?= e(url('pages/produk.php')) ?>" class="btn-admin-outline">&larr; Kembali</a>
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

    <form method="POST" action="" enctype="multipart/form-data" class="admin-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-grid-2">
            <div class="form-group">
                <label for="nama_produk">Nama Produk *</label>
                <input type="text" id="nama_produk" name="nama_produk" value="<?= e((string) $form['nama_produk']) ?>" required>
            </div>

            <div class="form-group">
                <label for="category_id">Kategori *</label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="deskripsi">Deskripsi Minuman *</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" required><?= e((string) $form['deskripsi']) ?></textarea>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="harga">Harga Regular (Rp) *</label>
                <input type="number" id="harga" name="harga" value="<?= e((string) $form['harga']) ?>" min="1000" step="500" required>
            </div>

            <div class="form-group" id="jumboPriceGroup">
                <label for="harga_jumbo">Harga Jumbo (Rp)</label>
                <input type="number" id="harga_jumbo" name="harga_jumbo" value="<?= e((string) $form['harga_jumbo']) ?>" min="1000" step="500">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="stok_status">Status Ketersediaan</label>
                <select id="stok_status" name="stok_status">
                    <option value="tersedia" <?= $form['stok_status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="habis" <?= $form['stok_status'] === 'habis' ? 'selected' : '' ?>>Stok Habis</option>
                </select>
            </div>

            <div class="form-group checkbox-stack">
                <label class="checkbox-label">
                    <input type="checkbox" name="has_size_options" value="1" id="hasSizeToggle" <?= $form['has_size_options'] ? 'checked' : '' ?>>
                    <span>Sediakan pilihan ukuran Regular &amp; Jumbo</span>
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="is_featured" value="1" <?= $form['is_featured'] ? 'checked' : '' ?>>
                    <span>Tampilkan di Produk Unggulan (Beranda)</span>
                </label>
            </div>
        </div>

        <div class="form-group">
            <label for="gambar">Ganti Foto Produk (Opsional &bull; JPG, PNG, WEBP Maks 2 MB)</label>
            <input type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-preview="#previewEdit">
            <div class="upload-preview-box">
                <img id="previewEdit" src="<?= e(product_image_url($product['gambar'])) ?>" alt="Foto <?= e($product['nama_produk']) ?>">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-admin-primary">Simpan Perubahan</button>
            <a href="<?= e(url('pages/produk.php')) ?>" class="btn-admin-outline">Batal</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
