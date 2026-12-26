<?php
require_once __DIR__ . '/../config/koneksi.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'pages/dashboard.php' : 'index.php');
}

$errors = [];
$form = [
    'nama'   => '',
    'email'  => '',
    'no_hp'  => '',
    'alamat' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $form['nama']   = trim((string) ($_POST['nama'] ?? ''));
        $form['email']  = trim((string) ($_POST['email'] ?? ''));
        $form['no_hp']  = trim((string) ($_POST['no_hp'] ?? ''));
        $form['alamat'] = trim((string) ($_POST['alamat'] ?? ''));
        $password       = (string) ($_POST['password'] ?? '');
        $confirm        = (string) ($_POST['password_confirm'] ?? '');

        if (mb_strlen($form['nama']) < 3) {
            $errors[] = 'Nama lengkap minimal 3 karakter.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($form['no_hp'] === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $form['no_hp'])) {
            $errors[] = 'Masukkan nomor telepon / WhatsApp yang valid (8-20 digit).';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Kata sandi minimal 6 karakter.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi kata sandi tidak cocok.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $check->execute([':email' => $form['email']]);
            if ($check->fetch()) {
                $errors[] = 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    'INSERT INTO users (nama, email, no_hp, alamat, password, role)
                     VALUES (:nama, :email, :no_hp, :alamat, :password, :role)'
                );
                $insert->execute([
                    ':nama'     => $form['nama'],
                    ':email'    => $form['email'],
                    ':no_hp'    => $form['no_hp'],
                    ':alamat'   => $form['alamat'],
                    ':password' => $hash,
                    ':role'     => 'customer',
                ]);

                $newUserId = (int) $pdo->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'     => $newUserId,
                    'nama'   => $form['nama'],
                    'email'  => $form['email'],
                    'no_hp'  => $form['no_hp'],
                    'alamat' => $form['alamat'],
                    'role'   => 'customer',
                ];

                set_flash('success', 'Pendaftaran berhasil! Selamat datang di ' . APP_NAME . ', ' . $form['nama'] . '.');
                redirect('index.php');
            }
        }
    }
}

$pageTitle = 'Daftar Akun Pelanggan';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card auth-card-wide reveal">
            <div class="auth-header">
                <span class="auth-badge">Gabung Member <?= e(APP_NAME) ?></span>
                <h1>Buat Akun Baru</h1>
                <p>Nikmati kemudahan memesan minuman kekinian favoritmu kapan saja.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" value="<?= e($form['nama']) ?>" placeholder="Contoh: Nadia Putri" required>
                    </div>

                    <div class="form-group">
                        <label for="no_hp">Nomor HP / WhatsApp</label>
                        <input type="tel" id="no_hp" name="no_hp" value="<?= e($form['no_hp']) ?>" placeholder="0812xxxxxxxx" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" placeholder="nama@email.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="alamat">Alamat Pengantaran (Opsional)</label>
                    <textarea id="alamat" name="alamat" rows="2" placeholder="Nama jalan, nomor rumah, patokan..."><?= e($form['alamat']) ?></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="password">Kata Sandi</label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required autocomplete="new-password">
                            <button type="button" class="toggle-password" aria-label="Tampilkan kata sandi">Lihat</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">Konfirmasi Kata Sandi</label>
                        <div class="password-wrap">
                            <input type="password" id="password_confirm" name="password_confirm" placeholder="Ulangi kata sandi" required autocomplete="new-password">
                            <button type="button" class="toggle-password" aria-label="Tampilkan kata sandi">Lihat</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Daftar &amp; Mulai Pesan</button>
            </form>

            <p class="auth-footer">
                Sudah memiliki akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk sekarang</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
