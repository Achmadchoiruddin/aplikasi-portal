document.addEventListener('DOMContentLoaded', function () {
    var backToTop = document.querySelector('[data-back-to-top]');
    if (backToTop) {
        var updateBackToTop = function () {
            backToTop.classList.toggle('is-visible', window.scrollY > 420);
        };
        window.addEventListener('scroll', updateBackToTop, { passive: true });
        updateBackToTop();
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    var lightbox = document.getElementById('photoLightbox');
    if (lightbox && window.bootstrap) {
        var image = lightbox.querySelector('[data-lightbox-image]');
        var caption = lightbox.querySelector('[data-lightbox-caption]');
        document.querySelectorAll('[data-lightbox-src]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                image.src = trigger.dataset.lightboxSrc || '';
                image.alt = trigger.dataset.lightboxCaption || 'Foto dokumentasi';
                caption.textContent = trigger.dataset.lightboxCaption || '';
            });
        });
        lightbox.addEventListener('hidden.bs.modal', function () {
            image.removeAttribute('src');
            image.alt = '';
            caption.textContent = '';
        });
    }

    document.querySelectorAll('img[data-fallback]').forEach(function (image) {
        image.addEventListener('error', function () {
            image.hidden = true;
            var placeholder = image.parentElement.querySelector('[data-image-placeholder]');
            if (placeholder) {
                placeholder.hidden = false;
            }
        });
    });
});
