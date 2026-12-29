<?php
require_once __DIR__ . '/../config/koneksi.php';

$isAjax = (
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest' ||
    str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
);

$respond = function (bool $ok, string $message, string $redirectTarget = 'customer/keranjang.php') use ($isAjax): void {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'        => $ok,
            'message'   => $message,
            'cartCount' => cart_count(),
            'cartTotal' => format_rupiah(cart_total()),
        ]);
        exit;
    }
    set_flash($ok ? 'success' : 'error', $message);
    redirect($redirectTarget);
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('customer/menu.php');
}

if (!verify_csrf()) {
    $respond(false, 'Permintaan tidak valid (token keamanan kadaluarsa).', 'customer/menu.php');
}

$action = trim((string) ($_POST['action'] ?? ''));

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'add':
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $qty       = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);
        $ukuran    = trim((string) ($_POST['ukuran'] ?? 'Regular'));

        if (!$productId) {
            $respond(false, 'Produk tidak ditemukan.', 'customer/menu.php');
        }
        $qty = max(1, min(50, (int) ($qty ?: 1)));

        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();

        if (!$product || $product['stok_status'] !== 'tersedia') {
            $respond(false, 'Maaf, produk sedang tidak tersedia.', 'customer/menu.php');
        }

        $hasJumbo = (int) $product['has_size_options'] === 1 && !empty($product['harga_jumbo']);
        if ($ukuran === 'Jumbo' && $hasJumbo) {
            $finalSize = 'Jumbo';
            $unitPrice = (int) $product['harga_jumbo'];
        } else {
            $finalSize = 'Regular';
            $unitPrice = (int) $product['harga'];
        }

        $cartKey = $productId . '_' . $finalSize;
        if (isset($_SESSION['cart'][$cartKey])) {
            $_SESSION['cart'][$cartKey]['qty'] = min(50, $_SESSION['cart'][$cartKey]['qty'] + $qty);
            $_SESSION['cart'][$cartKey]['harga'] = $unitPrice;
        } else {
            $_SESSION['cart'][$cartKey] = [
                'key'         => $cartKey,
                'product_id'  => (int) $product['id'],
                'nama_produk' => $product['nama_produk'],
                'gambar'      => $product['gambar'],
                'ukuran'      => $finalSize,
                'harga'       => $unitPrice,
                'qty'         => $qty,
            ];
        }

        $back = $_SERVER['HTTP_REFERER'] ?? '';
        $respond(true, $product['nama_produk'] . ' (' . $finalSize . ') ditambahkan ke keranjang!', 'customer/keranjang.php');
        break;

    case 'update':
        $key = trim((string) ($_POST['key'] ?? ''));
        $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);

        if ($key !== '' && isset($_SESSION['cart'][$key])) {
            if ($qty !== false && $qty <= 0) {
                unset($_SESSION['cart'][$key]);
                $respond(true, 'Produk dihapus dari keranjang.', 'customer/keranjang.php');
            } else {
                $newQty = max(1, min(50, (int) ($qty ?: 1)));
                $_SESSION['cart'][$key]['qty'] = $newQty;
                $respond(true, 'Jumlah pesanan berhasil diperbarui.', 'customer/keranjang.php');
            }
        }
        $respond(false, 'Item keranjang tidak ditemukan.', 'customer/keranjang.php');
        break;

    case 'remove':
        $key = trim((string) ($_POST['key'] ?? ''));
        if ($key !== '' && isset($_SESSION['cart'][$key])) {
            unset($_SESSION['cart'][$key]);
            $respond(true, 'Produk berhasil dihapus dari keranjang.', 'customer/keranjang.php');
        }
        $respond(false, 'Item keranjang tidak ditemukan.', 'customer/keranjang.php');
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        $respond(true, 'Keranjang belanja telah dikosongkan.', 'customer/keranjang.php');
        break;

    default:
        $respond(false, 'Aksi tidak dikenali.', 'customer/menu.php');
}
