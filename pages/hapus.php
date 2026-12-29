<?php
require_once __DIR__ . '/../config/koneksi.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/produk.php');
}

if (!verify_csrf()) {
    set_flash('error', 'Token keamanan tidak valid.');
    redirect('pages/produk.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'ID produk tidak valid.');
    redirect('pages/produk.php');
}

$stmt = $pdo->prepare('SELECT id, nama_produk, gambar FROM products WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Produk tidak ditemukan.');
    redirect('pages/produk.php');
}

$del = $pdo->prepare('DELETE FROM products WHERE id = :id');
$del->execute([':id' => $id]);

// Hapus file upload jika berasal dari upload baru
if (!empty($product['gambar']) && str_starts_with(basename($product['gambar']), 'drink-')) {
    $filePath = UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($product['gambar']);
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}

set_flash('success', 'Produk "' . $product['nama_produk'] . '" berhasil dihapus.');
redirect('pages/produk.php');
