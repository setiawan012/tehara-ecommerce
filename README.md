# TEHARA - Website E-Commerce Minuman Kekinian Non-Kopi

- **Nama:** Anugrah Setiawan
- **NIM:** 2511102441208
- **Tema Proyek:** Katalog & Pemesanan UMKM
- **Repositori GitHub:** https://github.com/setiawan012/tehara-ecommerce

Website toko online kedai es teh modern dan minuman kekinian non-kopi (**Tea Series**, **Milk Series**, dan **Premium Series**) yang dibangun menggunakan **HTML5 Semantik**, **CSS3 Native (Flexbox & Grid)**, **JavaScript Vanilla**, **PHP Native (PDO)**, dan **MySQL**.

---

## Fitur Utama

### Halaman Pelanggan
- **Beranda (`index.php`)**: Hero section modern, kategori minuman, produk unggulan, banner promo, dan informasi outlet.
- **Menu Produk (`customer/menu.php`)**: Menampilkan seluruh produk non-kopi, filter berdasarkan kategori, pencarian produk, pengurutan harga, pilihan ukuran **Regular** & **Jumbo**, serta tombol tambah ke keranjang interaktif.
- **Detail Produk (`customer/detail.php`)**: Foto produk, deskripsi lengkap, harga dinamis sesuai ukuran, pengatur jumlah cup, dan produk terkait.
- **Keranjang Belanja (`customer/keranjang.php`)**: Ubah jumlah pesanan, hapus item, kosongkan keranjang, serta kalkulasi subtotal dan total otomatis.
- **Checkout (`customer/checkout.php`)**: Form data pemesan, pilihan **Ambil di Toko** atau **Antar Kurir**, metode pembayaran (**QRIS**, **Tunai**, **Transfer Bank**), ringkasan pesanan, dan penyimpanan transaksi ke database.
- **Struk & Riwayat Pesanan (`customer/sukses.php`, `customer/riwayat.php`)**: Bukti pesanan digital beserta pantauan status pesanan.
- **Autentikasi (`auth/login.php`, `auth/register.php`, `auth/logout.php`)**: Registrasi pelanggan, login berbasis session, dan hashing kata sandi menggunakan `password_hash()` dan `password_verify()`.

### Dashboard Admin
- **Ringkasan Penjualan (`pages/dashboard.php`)**: Total pendapatan, total pesanan, total produk, total pelanggan, pesanan terbaru, dan ringkasan kategori.
- **Manajemen Produk (`pages/produk.php`, `pages/tambah.php`, `pages/edit.php`, `pages/hapus.php`)**: CRUD produk lengkap dengan validasi upload foto (ekstensi JPG/JPEG/PNG/WEBP, tipe MIME, dan batas ukuran maksimal 2 MB) serta opsi ukuran Regular/Jumbo.
- **Manajemen Kategori (`admin/kategori.php`)**: Tambah, edit, dan hapus kategori minuman (dengan validasi non-kopi dan proteksi kategori yang masih memiliki produk).
- **Manajemen Pesanan (`admin/pesanan.php`, `admin/pesanan_detail.php`)**: Filter status pesanan, lihat rincian item, dan ubah status (`Menunggu Konfirmasi`, `Sedang Diramu`, `Siap Diambil / Dikirim`, `Selesai`, `Dibatalkan`).
- **Data Pelanggan (`admin/pelanggan.php`)**: Daftar pelanggan terdaftar beserta jumlah transaksi dan total belanja.

---

## Struktur Proyek

```text
project-web/
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   └── admin.css
│   ├── js/
│   │   ├── main.js
│   │   └── admin.js
│   └── uploads/
│       └── ... (foto produk & placeholder)
├── config/
│   └── koneksi.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── admin_header.php
│   └── admin_footer.php
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── pages/
│   ├── dashboard.php
│   ├── produk.php
│   ├── tambah.php
│   ├── edit.php
│   └── hapus.php
├── admin/
│   ├── index.php
│   ├── kategori.php
│   ├── pesanan.php
│   ├── pesanan_detail.php
│   └── pelanggan.php
├── customer/
│   ├── menu.php
│   ├── detail.php
│   ├── cart_action.php
│   ├── keranjang.php
│   ├── checkout.php
│   ├── sukses.php
│   └── riwayat.php
├── database.sql
├── index.php
└── README.md
```

---

## Cara Menjalankan di XAMPP atau Laragon

1. **Salin Folder Proyek**
   - Untuk **XAMPP**: Salin folder `project-web` ke `C:\xampp\htdocs\project-web`.
   - Untuk **Laragon**: Salin folder `project-web` ke `C:\laragon\www\project-web`.

2. **Aktifkan Server**
   - Buka XAMPP Control Panel (atau Laragon), lalu jalankan module **Apache** dan **MySQL**.

3. **Import Database**
   - Buka `http://localhost/phpmyadmin` di browser.
   - Klik menu **Import**, pilih file `database.sql` dari dalam folder `project-web`, lalu klik **Go / Import**.
   - Database `db_tehara` beserta tabel (`users`, `categories`, `products`, `orders`, `order_details`) dan data awal akan otomatis dibuat.

4. **Sesuaikan Koneksi (Jika Diperlukan)**
   - Buka `config/koneksi.php`. Secara default konfigurasi menggunakan:
     - Host: `127.0.0.1`
     - Database: `db_tehara`
     - User: `root`
     - Password: `""` (kosong)

5. **Buka Website di Browser**
   - Halaman Pelanggan: `http://localhost/project-web/`
   - Halaman Login: `http://localhost/project-web/auth/login.php`
   - Dashboard Admin (setelah login admin): `http://localhost/project-web/pages/dashboard.php`

---

## Akun Demo Pengujian

| Peran | Email | Kata Sandi |
| :--- | :--- | :--- |
| **Admin** | `admin@tehara.id` | `password` |
| **Pelanggan** | `nadia@example.com` | `password` |
| **Pelanggan** | `raka@example.com` | `password` |

> Anda juga dapat mendaftarkan akun pelanggan baru melalui halaman **Daftar** (`auth/register.php`).
