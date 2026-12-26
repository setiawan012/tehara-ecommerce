<?php
require_once __DIR__ . '/../config/koneksi.php';
require_admin();

$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY id ASC')->fetchAll();
$errors = [];

$form = [
    'category_id'      => $categories[0]['id'] ?? '',
    'nama_produk'      => '',
    'deskripsi'        => '',
    'harga'            => '',
    'harga_jumbo'      => '',
    'has_size_options' => 1,
    'is_featured'      => 0,
    'stok_status'      => 'tersedia',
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
            $errors[] = 'Kategori minuman wajib dipilih.';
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

        // Validasi dan upload gambar
        $uploadedFile = null;
        if (empty($errors)) {
            $upload = upload_product_image($_FILES['gambar'] ?? []);
            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            } else {
                $uploadedFile = $upload['filename'];
            }
        }

        if (empty($errors) && $uploadedFile !== null) {
            $slug = slugify($form['nama_produk']) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            $stmt = $pdo->prepare(
                'INSERT INTO products (category_id, nama_produk, slug, deskripsi, harga, harga_jumbo, has_size_options, gambar, is_featured, stok_status)
                 VALUES (:cat_id, :nama, :slug, :deskripsi, :harga, :harga_jumbo, :has_size, :gambar, :featured, :stok)'
            );
            $stmt->execute([
                ':cat_id'      => $form['category_id'],
                ':nama'        => $form['nama_produk'],
                ':slug'        => $slug,
                ':deskripsi'   => $form['deskripsi'],
                ':harga'       => $form['harga'],
                ':harga_jumbo' => $form['harga_jumbo'],
                ':has_size'    => $form['has_size_options'],
                ':gambar'      => $uploadedFile,
                ':featured'    => $form['is_featured'],
                ':stok'        => $form['stok_status'],
            ]);

            set_flash('success', 'Produk "' . $form['nama_produk'] . '" berhasil ditambahkan.');
            redirect('pages/produk.php');
        }
    }
}

$adminPageTitle = 'Tambah Produk Minuman';
$adminActive = 'tambah';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="panel-card panel-narrow">
    <div class="panel-head">
        <div>
            <h2>Form Tambah Produk Baru</h2>
            <p>Pastikan produk merupakan minuman non-kopi yang sesuai dengan kategori kedai.</p>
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
                <input type="text" id="nama_produk" name="nama_produk" value="<?= e((string) $form['nama_produk']) ?>" placeholder="Contoh: Honey Yuzu Tea" required>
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
            <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Jelaskan komposisi rasa, aroma, dan topping minuman..." required><?= e((string) $form['deskripsi']) ?></textarea>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="harga">Harga Regular (Rp) *</label>
                <input type="number" id="harga" name="harga" value="<?= e((string) $form['harga']) ?>" min="1000" step="500" placeholder="Contoh: 10000" required>
            </div>

            <div class="form-group" id="jumboPriceGroup">
                <label for="harga_jumbo">Harga Jumbo (Rp)</label>
                <input type="number" id="harga_jumbo" name="harga_jumbo" value="<?= e((string) $form['harga_jumbo']) ?>" min="1000" step="500" placeholder="Contoh: 13000">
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
            <label for="gambar">Foto Produk * (JPG, PNG, WEBP &bull; Maks 2 MB)</label>
            <input type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required data-image-preview="#previewTambah">
            <div class="upload-preview-box">
                <img id="previewTambah" src="<?= e(url('assets/uploads/placeholder-drink.svg')) ?>" alt="Pratinjau foto produk">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-admin-primary">Simpan Produk</button>
            <a href="<?= e(url('pages/produk.php')) ?>" class="btn-admin-outline">Batal</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
