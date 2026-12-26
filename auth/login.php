<?php
require_once __DIR__ . '/../config/koneksi.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'pages/dashboard.php' : 'index.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Masukkan alamat email yang valid.';
        }
        if ($password === '') {
            $errors[] = 'Kata sandi wajib diisi.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id, nama, email, no_hp, alamat, password, role FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'     => (int) $user['id'],
                    'nama'   => $user['nama'],
                    'email'  => $user['email'],
                    'no_hp'  => $user['no_hp'],
                    'alamat' => $user['alamat'],
                    'role'   => $user['role'],
                ];

                set_flash('success', 'Selamat datang kembali, ' . $user['nama'] . '!');

                if ($user['role'] === 'admin') {
                    redirect('pages/dashboard.php');
                }

                $intended = $_SESSION['intended_url'] ?? '';
                unset($_SESSION['intended_url']);
                if ($intended !== '' && !str_contains($intended, '://')) {
                    redirect($intended);
                }
                redirect('index.php');
            } else {
                $errors[] = 'Email atau kata sandi tidak sesuai.';
            }
        }
    }
}

$pageTitle = 'Masuk Akun';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card reveal">
            <div class="auth-header">
                <span class="auth-badge">Selamat Datang Kembali</span>
                <h1>Masuk ke <?= e(APP_NAME) ?></h1>
                <p>Pesan minuman favorit lebih cepat, pantau status pesanan, dan kelola keranjang Anda.</p>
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

                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@email.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                        <button type="button" class="toggle-password" aria-label="Tampilkan kata sandi">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk Sekarang</button>
            </form>

            <div class="demo-accounts">
                <p class="demo-title">Akun Demo untuk Pengujian:</p>
                <div class="demo-grid">
                    <button type="button" class="demo-pill" data-demo-email="admin@tehara.id" data-demo-pass="password">
                        <strong>Admin:</strong> admin@tehara.id / password
                    </button>
                    <button type="button" class="demo-pill" data-demo-email="nadia@example.com" data-demo-pass="password">
                        <strong>Pelanggan:</strong> nadia@example.com / password
                    </button>
                </div>
            </div>

            <p class="auth-footer">
                Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar di sini</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
