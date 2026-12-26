<?php
require_once __DIR__ . '/../config/koneksi.php';

$cart = get_cart();
if (empty($cart)) {
    set_flash('warning', 'Keranjang belanja masih kosong. Pilih minuman terlebih dahulu.');
    redirect('customer/menu.php');
}

$user = current_user();
$errors = [];

$form = [
    'nama_pelanggan'    => $user['nama'] ?? '',
    'no_hp'             => $user['no_hp'] ?? '',
    'tipe_pengambilan'  => 'ambil_di_toko',
    'alamat'            => $user['alamat'] ?? '',
    'metode_pembayaran' => 'QRIS',
    'catatan'           => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $form['nama_pelanggan']    = trim((string) ($_POST['nama_pelanggan'] ?? ''));
        $form['no_hp']             = trim((string) ($_POST['no_hp'] ?? ''));
        $form['tipe_pengambilan']  = trim((string) ($_POST['tipe_pengambilan'] ?? 'ambil_di_toko'));
        $form['alamat']            = trim((string) ($_POST['alamat'] ?? ''));
        $form['metode_pembayaran'] = trim((string) ($_POST['metode_pembayaran'] ?? 'QRIS'));
        $form['catatan']           = trim((string) ($_POST['catatan'] ?? ''));

        if (mb_strlen($form['nama_pelanggan']) < 2) {
            $errors[] = 'Nama pelanggan wajib diisi minimal 2 karakter.';
        }
        if ($form['no_hp'] === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $form['no_hp'])) {
            $errors[] = 'Nomor telepon / WhatsApp tidak valid.';
        }
        if (!in_array($form['tipe_pengambilan'], ['ambil_di_toko', 'antar_kurir'], true)) {
            $form['tipe_pengambilan'] = 'ambil_di_toko';
        }
        if ($form['tipe_pengambilan'] === 'antar_kurir' && mb_strlen($form['alamat']) < 8) {
            $errors[] = 'Mohon isi alamat pengantaran lengkap jika memilih pesan antar.';
        }
        if (!in_array($form['metode_pembayaran'], ['Tunai', 'QRIS', 'Transfer Bank'], true)) {
            $errors[] = 'Pilih metode pembayaran yang tersedia.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                // Hitung ulang harga resmi dari database agar aman dari manipulasi
                $stmtProd = $pdo->prepare('SELECT id, nama_produk, harga, harga_jumbo, has_size_options, stok_status FROM products WHERE id = :id LIMIT 1');
                $verifiedItems = [];
                $grandTotal = 0;

                foreach ($cart as $item) {
                    $stmtProd->execute([':id' => (int) $item['product_id']]);
                    $prod = $stmtProd->fetch();

                    if (!$prod || $prod['stok_status'] !== 'tersedia') {
                        throw new RuntimeException('Produk "' . ($item['nama_produk'] ?? 'Pilihan') . '" sedang habis atau tidak tersedia.');
                    }

                    $hasJumbo = (int) $prod['has_size_options'] === 1 && !empty($prod['harga_jumbo']);
                    $ukuran = ($item['ukuran'] === 'Jumbo' && $hasJumbo) ? 'Jumbo' : 'Regular';
                    $hargaSatuan = $ukuran === 'Jumbo' ? (int) $prod['harga_jumbo'] : (int) $prod['harga'];
                    $qty = max(1, min(50, (int) $item['qty']));
                    $subtotal = $hargaSatuan * $qty;

                    $grandTotal += $subtotal;
                    $verifiedItems[] = [
                        'product_id'           => (int) $prod['id'],
                        'nama_produk_snapshot' => $prod['nama_produk'],
                        'ukuran'               => $ukuran,
                        'harga_satuan'         => $hargaSatuan,
                        'jumlah'               => $qty,
                        'subtotal'             => $subtotal,
                    ];
                }

                $kodePesanan = 'THR-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                $alamatFinal = $form['tipe_pengambilan'] === 'ambil_di_toko'
                    ? 'Ambil di Outlet ' . APP_NAME . ' (' . STORE_ADDRESS . ')'
                    : $form['alamat'];

                $stmtOrder = $pdo->prepare(
                    'INSERT INTO orders (kode_pesanan, user_id, nama_pelanggan, no_hp, tipe_pengambilan, alamat, catatan, metode_pembayaran, total_harga, status)
                     VALUES (:kode, :user_id, :nama, :hp, :tipe, :alamat, :catatan, :metode, :total, :status)'
                );
                $stmtOrder->execute([
                    ':kode'    => $kodePesanan,
                    ':user_id' => $user ? (int) $user['id'] : null,
                    ':nama'    => $form['nama_pelanggan'],
                    ':hp'      => $form['no_hp'],
                    ':tipe'    => $form['tipe_pengambilan'],
                    ':alamat'  => $alamatFinal,
                    ':catatan' => $form['catatan'],
                    ':metode'  => $form['metode_pembayaran'],
                    ':total'   => $grandTotal,
                    ':status'  => 'pending',
                ]);

                $orderId = (int) $pdo->lastInsertId();

                $stmtDetail = $pdo->prepare(
                    'INSERT INTO order_details (order_id, product_id, nama_produk_snapshot, ukuran, harga_satuan, jumlah, subtotal)
                     VALUES (:order_id, :product_id, :nama_produk, :ukuran, :harga, :jumlah, :subtotal)'
                );

                foreach ($verifiedItems as $vi) {
                    $stmtDetail->execute([
                        ':order_id'    => $orderId,
                        ':product_id'  => $vi['product_id'],
                        ':nama_produk' => $vi['nama_produk_snapshot'],
                        ':ukuran'      => $vi['ukuran'],
                        ':harga'       => $vi['harga_satuan'],
                        ':jumlah'      => $vi['jumlah'],
                        ':subtotal'    => $vi['subtotal'],
                    ]);
                }

                $pdo->commit();

                $_SESSION['cart'] = [];
                $_SESSION['last_order_code'] = $kodePesanan;

                redirect('customer/sukses.php?kode=' . urlencode($kodePesanan));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Terjadi gangguan saat memproses pesanan. Silakan coba lagi.';
            }
        }
    }
}

$totalHarga = cart_total();
$totalItems = cart_count();

$pageTitle = 'Checkout Pesanan';
$activePage = 'keranjang';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow">Langkah Terakhir</span>
        <h1>Checkout Pesanan</h1>
        <p>Lengkapi data pengambilan atau pengantaran serta pilih metode pembayaran.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="checkout-layout">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="checkout-form-col">
                <div class="form-card reveal">
                    <h2>1. Data Pemesan</h2>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="nama_pelanggan">Nama Lengkap *</label>
                            <input type="text" id="nama_pelanggan" name="nama_pelanggan" value="<?= e($form['nama_pelanggan']) ?>" placeholder="Masukkan nama pemesan" required>
                        </div>
                        <div class="form-group">
                            <label for="no_hp">Nomor Telepon / WhatsApp *</label>
                            <input type="tel" id="no_hp" name="no_hp" value="<?= e($form['no_hp']) ?>" placeholder="0812xxxxxxxx" required>
                        </div>
                    </div>
                </div>

                <div class="form-card reveal">
                    <h2>2. Pengambilan atau Pengantaran</h2>
                    <div class="radio-cards">
                        <label class="radio-card <?= $form['tipe_pengambilan'] === 'ambil_di_toko' ? 'active' : '' ?>">
                            <input type="radio" name="tipe_pengambilan" value="ambil_di_toko" <?= $form['tipe_pengambilan'] === 'ambil_di_toko' ? 'checked' : '' ?> data-delivery-toggle>
                            <div>
                                <strong>Ambil Langsung di Toko</strong>
                                <small><?= e(STORE_ADDRESS) ?></small>
                            </div>
                        </label>
                        <label class="radio-card <?= $form['tipe_pengambilan'] === 'antar_kurir' ? 'active' : '' ?>">
                            <input type="radio" name="tipe_pengambilan" value="antar_kurir" <?= $form['tipe_pengambilan'] === 'antar_kurir' ? 'checked' : '' ?> data-delivery-toggle>
                            <div>
                                <strong>Antar Kurir Outlet</strong>
                                <small>Dikirim langsung ke alamat tujuan Anda</small>
                            </div>
                        </label>
                    </div>

                    <div class="form-group <?= $form['tipe_pengambilan'] === 'ambil_di_toko' ? 'is-hidden' : '' ?>" id="addressFieldGroup">
                        <label for="alamat">Alamat Pengantaran Lengkap *</label>
                        <textarea id="alamat" name="alamat" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, dan patokan lokasi..."><?= e($form['alamat']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="catatan">Catatan Tambahan (Opsional)</label>
                        <input type="text" id="catatan" name="catatan" value="<?= e($form['catatan']) ?>" placeholder="Contoh: Less sugar, sedikit es batu, pisah kantong">
                    </div>
                </div>

                <div class="form-card reveal">
                    <h2>3. Metode Pembayaran</h2>
                    <div class="payment-options">
                        <?php
                        $metodeList = [
                            'QRIS'          => 'Scan QRIS (GoPay, OVO, DANA, ShopeePay, Mobile Banking)',
                            'Tunai'         => 'Bayar Tunai langsung di kasir atau saat kurir tiba',
                            'Transfer Bank' => 'Transfer ke Rekening BCA / Mandiri a.n. Tehara Minuman',
                        ];
                        foreach ($metodeList as $val => $desc):
                        ?>
                            <label class="radio-card <?= $form['metode_pembayaran'] === $val ? 'active' : '' ?>">
                                <input type="radio" name="metode_pembayaran" value="<?= e($val) ?>" <?= $form['metode_pembayaran'] === $val ? 'checked' : '' ?>>
                                <div>
                                    <strong><?= e($val) ?></strong>
                                    <small><?= e($desc) ?></small>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <aside class="checkout-summary-col">
                <div class="summary-card reveal">
                    <h2>Ringkasan Pesanan</h2>
                    <div class="checkout-items">
                        <?php foreach ($cart as $item): ?>
                            <div class="checkout-item">
                                <div>
                                    <strong><?= e($item['nama_produk']) ?></strong>
                                    <small><?= e($item['ukuran']) ?> &times; <?= (int) $item['qty'] ?></small>
                                </div>
                                <span><?= e(format_rupiah(((int) $item['harga']) * ((int) $item['qty']))) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="summary-rows">
                        <div class="summary-row">
                            <span>Total Minuman</span>
                            <strong><?= (int) $totalItems ?> Cup</strong>
                        </div>
                        <div class="summary-row">
                            <span>Ongkos Kirim</span>
                            <span class="text-success">Gratis Promo</span>
                        </div>
                    </div>

                    <div class="summary-total">
                        <span>Total Tagihan</span>
                        <strong><?= e(format_rupiah($totalHarga)) ?></strong>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">Konfirmasi Pesanan</button>
                    <a href="<?= e(url('customer/keranjang.php')) ?>" class="btn btn-ghost btn-block">Kembali ke Keranjang</a>
                </div>
            </aside>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
