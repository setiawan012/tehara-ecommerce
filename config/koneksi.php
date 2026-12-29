<?php
/**
 * Konfigurasi Koneksi Database (PDO MySQL) & Helper Inti Aplikasi
 * Proyek: TEHARA - E-Commerce Minuman Kekinian Non-Kopi
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Konfigurasi Database MySQL
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'db_tehara');
define('DB_USER', 'root');
define('DB_PASS', '');

// Identitas Toko
define('APP_NAME', 'TEHARA');
define('APP_TAGLINE', 'Segarnya Bikin Happy, Setiap Tegukan Penuh Cerita');
define('STORE_ADDRESS', 'Jl. Melati Raya No. 28, Coblong, Kota Bandung');
define('STORE_HOURS', 'Setiap Hari, 09.00 - 21.30 WIB');
define('STORE_PHONE', '0812-3456-7890');
define('STORE_EMAIL', 'halo@tehara.id');

// Path Direktori Proyek & Auto-Detect Base URL (mendukung XAMPP, Laragon, & php -S)
define('ROOT_PATH', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads');

$docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$appRoot = rtrim(str_replace('\\', '/', ROOT_PATH), '/');

if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
    $detectedBase = substr($appRoot, strlen($docRoot));
} else {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $detectedBase = preg_replace('#/(auth|customer|pages|admin)$#', '', rtrim($scriptDir, '/'));
}
define('BASE_URL', $detectedBase === '/' ? '' : rtrim((string) $detectedBase, '/'));

try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    $errorMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Koneksi Database Gagal</title>';
    echo '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#fff8f0;color:#1f242d;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}';
    echo '.box{max-width:560px;background:#fff;border:1px solid #ffd8b0;border-radius:16px;padding:28px;box-shadow:0 12px 30px rgba(255,107,0,.1);}';
    echo 'h1{margin:0 0 10px;color:#ff6b00;font-size:22px;}p{line-height:1.6;color:#4b5563;}code{background:#fff3e6;padding:2px 6px;border-radius:6px;color:#c2410c;}</style></head><body>';
    echo '<div class="box"><h1>Koneksi Database Gagal</h1>';
    echo '<p>Aplikasi belum dapat terhubung ke database MySQL <code>' . DB_NAME . '</code>.</p>';
    echo '<p>Pastikan service <strong>MySQL</strong> di XAMPP/Laragon sudah aktif dan file <code>database.sql</code> sudah di-import ke phpMyAdmin, lalu periksa konfigurasi di <code>config/koneksi.php</code>.</p>';
    echo '<p style="font-size:13px;color:#9ca3af;">Detail teknis: ' . $errorMsg . '</p></div></body></html>';
    exit;
}

/**
 * Menghasilkan URL absolut relatif terhadap BASE_URL proyek.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

/**
 * Redirect aman ke path internal.
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Escape HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka menjadi format mata uang Rupiah (contoh: Rp5.000, Rp16.000).
 */
function format_rupiah(int|float|string $angka): string
{
    return 'Rp' . number_format((int) $angka, 0, ',', '.');
}

/**
 * Membuat slug URL yang rapi dari teks.
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . time();
}

/**
 * Token CSRF untuk mengamankan form POST.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifikasi token CSRF dari request POST.
 */
function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Menyimpan pesan flash untuk ditampilkan setelah redirect.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan flash.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Informasi pengguna yang sedang login.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

/**
 * Proteksi halaman yang wajib login.
 */
function require_login(string $redirectBack = ''): void
{
    if (!is_logged_in()) {
        if ($redirectBack !== '') {
            $_SESSION['intended_url'] = $redirectBack;
        }
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        redirect('auth/login.php');
    }
}

/**
 * Proteksi halaman khusus Admin.
 */
function require_admin(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk menggunakan akun Admin.');
        redirect('auth/login.php');
    }
    if (!is_admin()) {
        set_flash('error', 'Akses ditolak. Halaman ini khusus untuk Administrator.');
        redirect('index.php');
    }
}

/**
 * Mengambil daftar item keranjang dari session.
 */
function get_cart(): array
{
    return $_SESSION['cart'] ?? [];
}

/**
 * Menghitung total jumlah gelas di keranjang.
 */
function cart_count(): int
{
    $total = 0;
    foreach (get_cart() as $item) {
        $total += (int) ($item['qty'] ?? 0);
    }
    return $total;
}

/**
 * Menghitung total nominal keranjang saat ini.
 */
function cart_total(): int
{
    $total = 0;
    foreach (get_cart() as $item) {
        $total += ((int) ($item['harga'] ?? 0)) * ((int) ($item['qty'] ?? 0));
    }
    return $total;
}

/**
 * Mengembalikan URL gambar produk dengan fallback aman jika file tidak ditemukan.
 */
function product_image_url(?string $filename): string
{
    $clean = basename((string) ($filename ?? ''));
    if ($clean !== '' && is_file(UPLOAD_PATH . DIRECTORY_SEPARATOR . $clean)) {
        return url('assets/uploads/' . rawurlencode($clean));
    }
    return url('assets/uploads/placeholder-drink.svg');
}

/**
 * Validasi dan upload gambar produk ke assets/uploads/.
 * Mengembalikan ['ok' => bool, 'filename' => ?string, 'error' => ?string].
 */
function upload_product_image(array $file, ?string $oldFilename = null): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'filename' => null, 'error' => 'File gambar belum dipilih.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Terjadi kesalahan saat mengunggah gambar.'];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran gambar maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowedMime, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Tipe file gambar tidak valid.'];
    }

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    $newName = 'drink-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = UPLOAD_PATH . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal menyimpan file gambar ke server.'];
    }

    // Hapus file lama jika berasal dari upload baru (bukan gambar seed bawaan)
    if ($oldFilename !== null && $oldFilename !== '' && str_starts_with(basename($oldFilename), 'drink-')) {
        $oldPath = UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($oldFilename);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    return ['ok' => true, 'filename' => $newName, 'error' => null];
}

/**
 * Label bahasa Indonesia & kelas CSS untuk status pesanan.
 */
function order_status_meta(string $status): array
{
    return match ($status) {
        'pending'    => ['label' => 'Menunggu Konfirmasi', 'class' => 'badge-warning'],
        'diproses'   => ['label' => 'Sedang Diramu', 'class' => 'badge-info'],
        'siap'       => ['label' => 'Siap Diambil / Dikirim', 'class' => 'badge-primary'],
        'selesai'    => ['label' => 'Selesai', 'class' => 'badge-success'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'badge-danger'],
        default      => ['label' => ucfirst($status), 'class' => 'badge-neutral'],
    };
}
