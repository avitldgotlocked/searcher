(() => {
    const grid = document.querySelector('.image-grid');
    const dialog = document.getElementById('image-preview');
    if (!(grid instanceof HTMLElement) || !(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const thumbs = Array.from(grid.querySelectorAll('.image-card-open'));
    if (thumbs.length === 0) {
        return;
    }

    const image = dialog.querySelector('.preview-image');
    const heading = dialog.querySelector('.preview-heading');
    const urlEl = dialog.querySelector('.preview-url');
    const visit = dialog.querySelector('.preview-visit');
    const closeBtn = dialog.querySelector('[data-preview-close]');
    const prevBtn = dialog.querySelector('[data-preview-prev]');
    const nextBtn = dialog.querySelector('[data-preview-next]');
    if (
        !(image instanceof HTMLImageElement)
        || !(heading instanceof HTMLElement)
        || !(urlEl instanceof HTMLElement)
        || !(visit instanceof HTMLAnchorElement)
    ) {
        return;
    }

    let index = 0;
    let loadToken = 0;

    const isSafeHttp = (value) => {
        if (typeof value !== 'string' || value === '') {
            return false;
        }
        try {
            const parsed = new URL(value, window.location.origin);
            return parsed.protocol === 'http:' || parsed.protocol === 'https:';
        } catch {
            return false;
        }
    };

    const thumbFallback = (thumb) => {
        const nested = thumb.querySelector('img');
        if (!(nested instanceof HTMLImageElement)) {
            return '';
        }

        return isSafeHttp(nested.currentSrc || nested.src || '') ? (nested.currentSrc || nested.src || '') : '';
    };

    const setPreviewSrc = (src, token) => {
        image.classList.add('is-loading');
        image.removeAttribute('src');

        const reveal = () => {
            if (token !== loadToken) {
                return;
            }
            image.classList.remove('is-loading');
        };

        image.onload = reveal;
        image.onerror = () => {
            if (token !== loadToken) {
                return;
            }
            const fallback = thumbFallback(thumbs[index]);
            if (fallback !== '' && image.getAttribute('src') !== fallback) {
                image.src = fallback;
                return;
            }
            reveal();
        };

        if (src === '' || !isSafeHttp(src)) {
            reveal();
            return;
        }
        image.src = src;
    };

    const show = (nextIndex) => {
        index = (nextIndex + thumbs.length) % thumbs.length;
        const thumb = thumbs[index];
        if (!(thumb instanceof HTMLElement)) {
            return;
        }

        const token = ++loadToken;
        thumbs.forEach((el) => el.classList.toggle('is-open', el === thumb));
        heading.textContent = thumb.dataset.title || '';
        urlEl.textContent = thumb.dataset.display || '';
        const page = thumb.dataset.page || '';
        if (isSafeHttp(page)) {
            visit.href = page;
            visit.removeAttribute('hidden');
        } else {
            visit.removeAttribute('href');
            visit.setAttribute('hidden', '');
        }
        const previewSrc = thumb.dataset.full || thumbFallback(thumb);
        setPreviewSrc(isSafeHttp(previewSrc) ? previewSrc : thumbFallback(thumb), token);

        if (thumbs.length < 2) {
            prevBtn?.setAttribute('hidden', '');
            nextBtn?.setAttribute('hidden', '');
        } else {
            prevBtn?.removeAttribute('hidden');
            nextBtn?.removeAttribute('hidden');
        }
    };

    const open = (nextIndex) => {
        show(nextIndex);
        if (!dialog.open) {
            dialog.showModal();
        }
    };

    const close = () => {
        loadToken += 1;
        thumbs.forEach((el) => el.classList.remove('is-open'));
        image.classList.add('is-loading');
        image.removeAttribute('src');
        if (dialog.open) {
            dialog.close();
        }
    };

    thumbs.forEach((thumb, i) => {
        thumb.addEventListener('click', () => open(i));
    });
    closeBtn?.addEventListener('click', close);
    prevBtn?.addEventListener('click', () => show(index - 1));
    nextBtn?.addEventListener('click', () => show(index + 1));

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            close();
        }
    });
    dialog.addEventListener('close', () => {
        thumbs.forEach((el) => el.classList.remove('is-open'));
        image.classList.add('is-loading');
        image.removeAttribute('src');
    });
    document.addEventListener('keydown', (event) => {
        if (!dialog.open) {
            return;
        }
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            show(index - 1);
        }
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            show(index + 1);
        }
    });
})();
