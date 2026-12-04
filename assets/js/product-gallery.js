(() => {
    'use strict';

    const gallery = document.querySelector('[data-product-gallery]');
    if (!gallery) return;

    const slides = Array.from(gallery.querySelectorAll('[data-gallery-slide]'));
    const thumbs = Array.from(document.querySelectorAll('[data-gallery-thumb]'));
    const previous = gallery.querySelector('[data-gallery-prev]');
    const next = gallery.querySelector('[data-gallery-next]');
    const counter = gallery.querySelector('[data-gallery-counter]');
    if (slides.length < 2) return;

    let activeIndex = 0;

    const showSlide = (index) => {
        activeIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, i) => {
            const active = i === activeIndex;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            const video = slide.querySelector('video');
            if (video && !active) video.pause();
        });

        thumbs.forEach((thumb, i) => {
            const active = i === activeIndex;
            thumb.classList.toggle('is-active', active);
            thumb.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (counter) counter.textContent = `${activeIndex + 1} / ${slides.length}`;
    };

    previous?.addEventListener('click', () => showSlide(activeIndex - 1));
    next?.addEventListener('click', () => showSlide(activeIndex + 1));
    thumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
            const index = Number.parseInt(thumb.dataset.galleryThumb || '0', 10);
            if (Number.isInteger(index)) showSlide(index);
        });
    });

    gallery.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') showSlide(activeIndex + 1);
        if (event.key === 'ArrowRight') showSlide(activeIndex - 1);
    });

    showSlide(0);
})();
