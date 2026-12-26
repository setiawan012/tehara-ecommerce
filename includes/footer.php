    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <div class="brand-logo footer-logo">
                    <span class="brand-icon" aria-hidden="true">
                        <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect width="36" height="36" rx="11" fill="url(#teharaGradFoot)"/>
                            <path d="M12 13H24L22.5 26.5C22.3 27.9 21.1 29 19.7 29H16.3C14.9 29 13.7 27.9 13.5 26.5L12 13Z" fill="#FFFFFF"/>
                            <path d="M11 11.5C11 10.7 11.7 10 12.5 10H23.5C24.3 10 25 10.7 25 11.5H11Z" fill="#FFE082"/>
                            <defs>
                                <linearGradient id="teharaGradFoot" x1="0" y1="0" x2="36" y2="36" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#FF6B00"/>
                                    <stop offset="1" stop-color="#FFB800"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </span>
                    <span class="brand-text">
                        <strong><?= e(APP_NAME) ?></strong>
                        <small>Freshly Brewed Non-Coffee</small>
                    </span>
                </div>
                <p class="footer-desc">
                    Kedai es teh modern dengan racikan daun teh pilihan, susu segar berkualitas, dan topping premium tanpa kopi. Segar setiap hari untuk menemani aktivitasmu.
                </p>
            </div>

            <div class="footer-col">
                <h3>Navigasi</h3>
                <ul>
                    <li><a href="<?= e(url('index.php')) ?>">Beranda</a></li>
                    <li><a href="<?= e(url('customer/menu.php')) ?>">Semua Menu</a></li>
                    <li><a href="<?= e(url('customer/menu.php?kategori=tea-series')) ?>">Tea Series</a></li>
                    <li><a href="<?= e(url('customer/menu.php?kategori=milk-series')) ?>">Milk Series</a></li>
                    <li><a href="<?= e(url('customer/menu.php?kategori=premium-series')) ?>">Premium Series</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Layanan</h3>
                <ul>
                    <li><a href="<?= e(url('customer/keranjang.php')) ?>">Keranjang Belanja</a></li>
                    <li><a href="<?= e(url('customer/checkout.php')) ?>">Checkout Pesanan</a></li>
                    <li><a href="<?= e(url('customer/riwayat.php')) ?>">Riwayat Pesanan</a></li>
                    <li><a href="<?= e(url('auth/login.php')) ?>">Masuk / Daftar</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Outlet &amp; Jam Buka</h3>
                <ul class="footer-info">
                    <li><strong>Alamat:</strong> <?= e(STORE_ADDRESS) ?></li>
                    <li><strong>Buka:</strong> <?= e(STORE_HOURS) ?></li>
                    <li><strong>Telepon:</strong> <?= e(STORE_PHONE) ?></li>
                    <li><strong>Email:</strong> <?= e(STORE_EMAIL) ?></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> Modern Tea Bar. Dibuat dengan HTML5, CSS3 Native, PHP Native &amp; MySQL.</p>
                <span class="footer-note">100% Non-Kopi &bull; Segar Setiap Hari</span>
            </div>
        </div>
    </footer>

    <div class="toast-container" id="toastContainer" aria-live="polite"></div>
    <script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
