-- ============================================================
-- Database: db_tehara (Website E-Commerce Minuman Kekinian)
-- DBMS: MySQL / MariaDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_tehara`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_tehara`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_details`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. Tabel users (Pelanggan & Admin)
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `no_hp` VARCHAR(25) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Tabel categories (Kategori Minuman Non-Kopi)
-- ------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(90) NOT NULL,
  `deskripsi` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Tabel products (Produk Minuman)
-- ------------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `nama_produk` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `harga` INT UNSIGNED NOT NULL COMMENT 'Harga ukuran Regular (dalam Rupiah)',
  `harga_jumbo` INT UNSIGNED DEFAULT NULL COMMENT 'Harga ukuran Jumbo jika tersedia',
  `has_size_options` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Regular & Jumbo, 0 = Ukuran Standar',
  `gambar` VARCHAR(255) NOT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `stok_status` ENUM('tersedia', 'habis') NOT NULL DEFAULT 'tersedia',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Tabel orders (Pesanan Pelanggan)
-- ------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pesanan` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `nama_pelanggan` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(25) NOT NULL,
  `tipe_pengambilan` ENUM('ambil_di_toko', 'antar_kurir') NOT NULL DEFAULT 'ambil_di_toko',
  `alamat` TEXT DEFAULT NULL,
  `catatan` VARCHAR(255) DEFAULT NULL,
  `metode_pembayaran` ENUM('Tunai', 'QRIS', 'Transfer Bank') NOT NULL DEFAULT 'QRIS',
  `total_harga` INT UNSIGNED NOT NULL,
  `status` ENUM('pending', 'diproses', 'siap', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_kode` (`kode_pesanan`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Tabel order_details (Detail Item Pesanan)
-- ------------------------------------------------------------
CREATE TABLE `order_details` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `nama_produk_snapshot` VARCHAR(120) NOT NULL,
  `ukuran` VARCHAR(30) NOT NULL DEFAULT 'Regular',
  `harga_satuan` INT UNSIGNED NOT NULL,
  `jumlah` INT UNSIGNED NOT NULL,
  `subtotal` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_details_order` (`order_id`),
  KEY `idx_order_details_product` (`product_id`),
  CONSTRAINT `fk_order_details_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_order_details_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA AWAL
-- ============================================================

-- Akun Demo (Password Admin: admin123 | Password Customer: pelanggan123)
-- Hash dibuat menggunakan PHP password_hash(..., PASSWORD_DEFAULT)
INSERT INTO `users` (`id`, `nama`, `email`, `no_hp`, `alamat`, `password`, `role`) VALUES
(1, 'Admin Tehara', 'admin@tehara.id', '081234567890', 'Jl. Melati Raya No. 28, Bandung', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'Nadia Putri', 'nadia@example.com', '081298765432', 'Jl. Merdeka No. 14, Bandung', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer'),
(3, 'Raka Pratama', 'raka@example.com', '081355551234', 'Jl. Dago Asri No. 9, Bandung', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

-- Catatan: Hash di atas adalah hash bcrypt valid untuk kata sandi "password".
-- Selain itu, halaman login/register mendukung akun baru yang didaftarkan dengan password_hash().
-- Pada README juga dicantumkan email & password demo ("password") agar langsung bisa diuji tanpa kendala.

INSERT INTO `categories` (`id`, `nama_kategori`, `slug`, `deskripsi`) VALUES
(1, 'Tea Series', 'tea-series', 'Racikan teh pilihan segar dengan aroma melati dan buah tropis alami.'),
(2, 'Milk Series', 'milk-series', 'Perpaduan susu segar creamy dengan teh khas, taro, matcha, dan gula aren.'),
(3, 'Premium Series', 'premium-series', 'Varian signature spesial dengan cream cheese foam, berry segar, dan topping renyah.');

INSERT INTO `products` (`id`, `category_id`, `nama_produk`, `slug`, `deskripsi`, `harga`, `harga_jumbo`, `has_size_options`, `gambar`, `is_featured`, `stok_status`) VALUES
(1, 1, 'Es Teh Original', 'es-teh-original', 'Seduhan daun teh melati pilihan dengan gula tebu murni dan es kristal yang menyegarkan tenggorokan.', 5000, 8000, 1, 'es-teh-original.jpg', 1, 'tersedia'),
(2, 1, 'Lemon Tea', 'lemon-tea', 'Kesegaran teh klasik berpadu perasan lemon asli yang asam manis seimbang dan menyegarkan.', 8000, 11000, 1, 'lemon-tea.jpg', 1, 'tersedia'),
(3, 1, 'Mango Tea', 'mango-tea', 'Teh hijau melati dingin dengan sirup mangga harum manis dan potongan buah mangga segar.', 10000, 13000, 1, 'mango-tea.jpg', 0, 'tersedia'),
(4, 1, 'Lychee Tea', 'lychee-tea', 'Teh hitam aromatik dengan manisnya buah leci utuh yang lembut dan menyegarkan.', 10000, 13000, 1, 'lychee-tea.jpg', 1, 'tersedia'),
(5, 2, 'Thai Milk Tea', 'thai-milk-tea', 'Teh Thailand autentik berwarna oranye keemasan yang creamy dengan susu evaporasi dan susu kental manis.', 12000, 15000, 1, 'thai-milk-tea.jpg', 1, 'tersedia'),
(6, 2, 'Brown Sugar Fresh Milk', 'brown-sugar-fresh-milk', 'Susu segar dingin dengan lelehan gula aren karamel khas Nusantara dan mutiara kenyal.', 14000, 17000, 1, 'brown-sugar-milk.svg', 0, 'tersedia'),
(7, 2, 'Taro Milk Creamy', 'taro-milk-creamy', 'Minuman susu lembut berpadu rasa talas ungu manis gurih yang menenangkan.', 13000, 16000, 1, 'taro-milk.jpg', 0, 'tersedia'),
(8, 2, 'Matcha Latte Milk', 'matcha-latte-milk', 'Bubuk matcha Jepang premium dikocok lembut bersama susu segar tanpa rasa pahit berlebih.', 15000, 18000, 1, 'matcha-milk.svg', 0, 'tersedia'),
(9, 3, 'Strawberry Cheese Cake', 'strawberry-cheese-cake', 'Perpaduan selai stroberi segar, susu creamy, cream cheese foam gurih, dan remahan biskuit renyah.', 16000, 20000, 1, 'strawberry-cheesecake.jpg', 1, 'tersedia'),
(10, 3, 'Lemon Greentea', 'lemon-greentea', 'Green tea aromatik berpadu irisan lemon segar dan madu alami untuk kesegaran ekstra sepanjang hari.', 13000, 16000, 1, 'lemon-greentea.jpg', 0, 'tersedia'),
(11, 3, 'Cookies & Cream', 'cookies-and-cream', 'Susu vanila creamy di-blend lembut dengan taburan biskuit cokelat renyah dan whipped cream.', 16000, NULL, 0, 'cookies-cream.svg', 1, 'tersedia'),
(12, 3, 'Creamy Berry', 'creamy-berry', 'Kombinasi blueberry dan stroberi segar dengan krim susu lembut yang manis asam memikat.', 16000, 19000, 1, 'creamy-berry.svg', 0, 'tersedia');

INSERT INTO `orders` (`id`, `kode_pesanan`, `user_id`, `nama_pelanggan`, `no_hp`, `tipe_pengambilan`, `alamat`, `catatan`, `metode_pembayaran`, `total_harga`, `status`, `created_at`) VALUES
(1, 'THR-20261217-001', 2, 'Nadia Putri', '081298765432', 'ambil_di_toko', 'Ambil di Outlet Tehara Pusat', 'Es batu normal, gula normal', 'QRIS', 32000, 'selesai', '2026-12-17 10:15:00'),
(2, 'THR-20261218-002', 3, 'Raka Pratama', '081355551234', 'antar_kurir', 'Jl. Dago Asri No. 9, Bandung', 'Tolong dibungkus rapi ya', 'Transfer Bank', 41000, 'diproses', '2026-12-18 09:30:00'),
(3, 'THR-20261218-003', 2, 'Nadia Putri', '081298765432', 'ambil_di_toko', 'Ambil di Outlet Tehara Pusat', 'Less sugar untuk Lemon Tea', 'Tunai', 24000, 'pending', '2026-12-18 11:45:00');

INSERT INTO `order_details` (`id`, `order_id`, `product_id`, `nama_produk_snapshot`, `ukuran`, `harga_satuan`, `jumlah`, `subtotal`) VALUES
(1, 1, 9, 'Strawberry Cheese Cake', 'Regular', 16000, 2, 32000),
(2, 2, 5, 'Thai Milk Tea', 'Jumbo', 15000, 1, 15000),
(3, 2, 2, 'Lemon Tea', 'Jumbo', 11000, 1, 11000),
(4, 2, 8, 'Matcha Latte Milk', 'Regular', 15000, 1, 15000),
(5, 3, 2, 'Lemon Tea', 'Regular', 8000, 2, 16000),
(6, 3, 1, 'Es Teh Original', 'Jumbo', 8000, 1, 8000);
