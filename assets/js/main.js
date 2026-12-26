/**
 * TEHARA - Vanilla JavaScript Interaktif Pelanggan
 */
document.addEventListener('DOMContentLoaded', () => {
    const formatRupiah = (angka) => {
        const n = parseInt(angka, 10) || 0;
        return 'Rp' + n.toLocaleString('id-ID');
    };

    // 1. Efek scroll header & tutup alert flash
    const header = document.getElementById('siteHeader');
    window.addEventListener('scroll', () => {
        if (!header) return;
        header.classList.toggle('is-scrolled', window.scrollY > 12);
    }, { passive: true });

    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('.alert')?.remove();
        });
    });

    // 2. Menu navigasi mobile
    const menuToggle = document.getElementById('menuToggle');
    const mainNav = document.getElementById('mainNav');
    if (menuToggle && mainNav) {
        menuToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // 3. Animasi scroll reveal menggunakan IntersectionObserver
    const revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });

        revealEls.forEach((el) => observer.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    // 4. Toast Notification Helper
    const showToast = (message, isError = false) => {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = 'toast' + (isError ? ' toast-error' : '');
        toast.textContent = message;
        container.appendChild(toast);

        requestAnimationFrame(() => toast.classList.add('toast-show'));

        setTimeout(() => {
            toast.classList.remove('toast-show');
            setTimeout(() => toast.remove(), 260);
        }, 2800);
    };

    // 5. Interaksi Pilihan Ukuran (Regular / Jumbo) & Stepper Jumlah
    const updateCardPriceAndSubtotal = (container) => {
        if (!container) return;
        const checkedSize = container.querySelector('input[name="ukuran"]:checked');
        const priceEl = container.querySelector('[data-price-display]');
        const subtotalEl = container.querySelector('[data-subtotal-display]');
        const qtyInput = container.querySelector('input[name="qty"]');

        const unitPrice = checkedSize
            ? parseInt(checkedSize.dataset.price || '0', 10)
            : 0;

        if (checkedSize && priceEl && unitPrice > 0) {
            priceEl.textContent = formatRupiah(unitPrice);
        }

        if (subtotalEl && qtyInput) {
            const qty = Math.max(1, parseInt(qtyInput.value || '1', 10));
            const fallbackPrice = unitPrice > 0
                ? unitPrice
                : parseInt((priceEl?.textContent || '').replace(/[^0-9]/g, ''), 10) || 0;
            subtotalEl.textContent = formatRupiah(fallbackPrice * qty);
        }
    };

    document.querySelectorAll('[data-product-card]').forEach((card) => {
        const radios = card.querySelectorAll('input[name="ukuran"]');
        radios.forEach((radio) => {
            radio.addEventListener('change', () => {
                const group = radio.closest('.size-pills, .size-cards');
                if (group) {
                    group.querySelectorAll('.size-pill, .size-card').forEach((lbl) => lbl.classList.remove('active'));
                    radio.closest('.size-pill, .size-card')?.classList.add('active');
                }
                updateCardPriceAndSubtotal(card);
            });
        });

        const stepper = card.querySelector('[data-qty-stepper]');
        if (stepper) {
            const input = stepper.querySelector('input[name="qty"]');
            const decBtn = stepper.querySelector('[data-qty-dec]');
            const incBtn = stepper.querySelector('[data-qty-inc]');

            decBtn?.addEventListener('click', () => {
                const cur = parseInt(input.value || '1', 10);
                input.value = String(Math.max(1, cur - 1));
                updateCardPriceAndSubtotal(card);
            });

            incBtn?.addEventListener('click', () => {
                const cur = parseInt(input.value || '1', 10);
                input.value = String(Math.min(50, cur + 1));
                updateCardPriceAndSubtotal(card);
            });

            input?.addEventListener('input', () => {
                updateCardPriceAndSubtotal(card);
            });
        }
    });

    // 6. Tambah ke Keranjang via Fetch (dengan fallback POST standar jika gagal)
    document.querySelectorAll('form.js-add-cart').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitBtn = form.querySelector('.btn-add-cart');
            const originalText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Menambahkan...';
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });

                const data = await response.json();
                if (data.ok) {
                    const badge = document.getElementById('cartBadge');
                    if (badge) {
                        badge.textContent = data.cartCount;
                        badge.classList.remove('pop');
                        void badge.offsetWidth;
                        badge.classList.add('pop');
                    }
                    showToast(data.message);
                } else {
                    showToast(data.message || 'Gagal menambahkan ke keranjang.', true);
                }
            } catch (err) {
                form.submit();
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            }
        });
    });

    // 7. Checkout: toggle alamat pengantaran & highlight radio card
    const deliveryRadios = document.querySelectorAll('[data-delivery-toggle]');
    const addressGroup = document.getElementById('addressFieldGroup');
    const addressInput = document.getElementById('alamat');

    const syncDeliveryState = () => {
        const selected = document.querySelector('input[name="tipe_pengambilan"]:checked');
        if (!selected || !addressGroup) return;
        const isDelivery = selected.value === 'antar_kurir';
        addressGroup.classList.toggle('is-hidden', !isDelivery);
        if (addressInput) {
            addressInput.required = isDelivery;
        }
    };

    deliveryRadios.forEach((radio) => {
        radio.addEventListener('change', syncDeliveryState);
    });
    syncDeliveryState();

    document.querySelectorAll('.radio-card input[type="radio"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const name = radio.getAttribute('name');
            document.querySelectorAll(`.radio-card input[name="${name}"]`).forEach((r) => {
                r.closest('.radio-card')?.classList.toggle('active', r.checked);
            });
        });
    });

    // 8. Halaman Auth: Toggle Lihat Password & Isi Cepat Akun Demo
    document.querySelectorAll('.toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.previousElementSibling;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Sembunyi' : 'Lihat';
        });
    });

    document.querySelectorAll('[data-demo-email]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passInput = document.getElementById('password');
            if (emailInput && passInput) {
                emailInput.value = btn.dataset.demoEmail || '';
                passInput.value = btn.dataset.demoPass || '';
                showToast('Akun demo terisi! Klik "Masuk Sekarang".');
            }
        });
    });
});
