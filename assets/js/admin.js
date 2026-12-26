/**
 * TEHARA - Vanilla JavaScript Admin Panel
 */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');

    const setSidebar = (open) => {
        sidebar?.classList.toggle('is-open', open);
        backdrop?.classList.toggle('is-open', open);
    };

    toggleBtn?.addEventListener('click', () => setSidebar(true));
    closeBtn?.addEventListener('click', () => setSidebar(false));
    backdrop?.addEventListener('click', () => setSidebar(false));

    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.admin-alert')?.remove());
    });

    // Toggle input harga Jumbo sesuai checkbox pilihan ukuran
    const hasSizeToggle = document.getElementById('hasSizeToggle');
    const jumboGroup = document.getElementById('jumboPriceGroup');
    const jumboInput = document.getElementById('harga_jumbo');

    const syncJumboVisibility = () => {
        if (!hasSizeToggle || !jumboGroup) return;
        const enabled = hasSizeToggle.checked;
        jumboGroup.style.opacity = enabled ? '1' : '0.45';
        if (jumboInput) {
            jumboInput.disabled = !enabled;
            jumboInput.required = enabled;
        }
    };

    if (hasSizeToggle) {
        hasSizeToggle.addEventListener('change', syncJumboVisibility);
        syncJumboVisibility();
    }

    // Pratinjau foto produk sebelum upload
    document.querySelectorAll('[data-image-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const targetSelector = input.getAttribute('data-image-preview');
            const previewImg = targetSelector ? document.querySelector(targetSelector) : null;
            const file = input.files && input.files[0];
            if (!previewImg || !file) return;

            const reader = new FileReader();
            reader.onload = (e) => {
                if (typeof e.target?.result === 'string') {
                    previewImg.src = e.target.result;
                }
            };
            reader.readAsDataURL(file);
        });
    });
});
