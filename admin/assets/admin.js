(() => {
    const sidebar = document.querySelector('#adminSidebar');
    const scrim = document.querySelector('.sidebar-scrim');
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const close = () => {
        if (!sidebar || !scrim) return;
        sidebar.classList.remove('is-open');
        scrim.classList.remove('is-open');
    };
    if (toggle && sidebar && scrim) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('is-open');
            scrim.classList.toggle('is-open');
        });
        scrim.addEventListener('click', close);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close();
        });
        sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', close));
    }
    document.querySelectorAll('[data-other-category-select]').forEach((select) => {
        const categoryField = select.closest('.col-12')?.querySelector('[data-other-category-field]');
        const categoryInput = categoryField?.querySelector('input');
        if (!categoryField || !categoryInput) return;
        const updateCategoryField = () => {
            const isOther = select.value === 'other';
            categoryField.hidden = !isOther;
            categoryInput.required = isOther;
        };
        select.addEventListener('change', updateCategoryField);
        updateCategoryField();
    });
    const heroFileInput = document.querySelector('#home_hero_image');
    const heroPreviewWrap = document.querySelector('#homeHeroUploadPreview');
    const heroPreviewImage = document.querySelector('#homeHeroPreviewImage');
    if (heroFileInput && heroPreviewWrap && heroPreviewImage) {
        let previewUrl = null;
        heroFileInput.addEventListener('change', () => {
            const file = heroFileInput.files?.[0];
            if (!file) {
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = null;
                heroPreviewWrap.hidden = true;
                return;
            }
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                heroPreviewWrap.hidden = true;
                return;
            }
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            heroPreviewImage.src = previewUrl;
            heroPreviewWrap.hidden = false;
        });
    }
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.closest('.input-group')?.querySelector('input');
            if (!input) return;
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
            button.innerHTML = `<i class="bi ${showing ? 'bi-eye' : 'bi-eye-slash'}"></i>`;
        });
    });
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Lanjutkan tindakan ini?')) event.preventDefault();
        });
    });
})();
