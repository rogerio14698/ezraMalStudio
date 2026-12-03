// =====================================================================
// Galería interactiva (sections/galeria.blade.php)
//   - Visor de imágenes: cualquier enlace con [data-lightbox] se abre en un
//     <dialog> a pantalla completa. Funciona con ratón, teclado y táctil.
//   - Carga escalonada: se muestra enseguida la variante más grande
//     (data-preview) y, en segundo plano, se sustituye por el ORIGINAL
//     (href) a máxima calidad.
//   - Filtros por colección (data-gallery-filters / data-filter).
// =====================================================================

const SWIPE_DISTANCE = 50;
const CLOSE_SWIPE_DISTANCE = 90;

const ICON = {
    close: '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
    prev: '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    next: '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
};

function buildViewer() {
    const dialog = document.createElement('dialog');
    dialog.className = 'lightbox';
    dialog.setAttribute('aria-label', 'Visor de imágenes');
    dialog.innerHTML = `
        <div class="lightbox__bar">
            <span class="lightbox__count" aria-live="polite"></span>
            <a class="lightbox__original" target="_blank" rel="noopener">Abrir original</a>
            <button class="lightbox__btn lightbox__close" type="button" aria-label="Cerrar visor">${ICON.close}</button>
        </div>
        <div class="lightbox__stage">
            <img class="lightbox__img" alt="" draggable="false">
            <span class="lightbox__spinner" aria-hidden="true"></span>
            <button class="lightbox__btn lightbox__nav lightbox__nav--prev" type="button" aria-label="Imagen anterior">${ICON.prev}</button>
            <button class="lightbox__btn lightbox__nav lightbox__nav--next" type="button" aria-label="Imagen siguiente">${ICON.next}</button>
        </div>
        <p class="lightbox__caption"></p>
    `;
    document.body.appendChild(dialog);

    return dialog;
}

export function initLightbox() {
    const triggers = document.querySelectorAll('[data-lightbox]');
    if (!triggers.length || typeof HTMLDialogElement === 'undefined') return;

    const dialog = buildViewer();
    const img = dialog.querySelector('.lightbox__img');
    const caption = dialog.querySelector('.lightbox__caption');
    const count = dialog.querySelector('.lightbox__count');
    const original = dialog.querySelector('.lightbox__original');
    const prev = dialog.querySelector('.lightbox__nav--prev');
    const next = dialog.querySelector('.lightbox__nav--next');
    const stage = dialog.querySelector('.lightbox__stage');

    let items = [];
    let index = 0;
    let opener = null;

    const preload = (url) => {
        const image = new Image();
        image.decoding = 'async';
        image.src = url;
        return image;
    };

    const show = (i) => {
        index = (i + items.length) % items.length;
        const link = items[index];
        const fullUrl = link.href;
        const previewUrl = link.dataset.preview || fullUrl;
        const text = link.dataset.caption || '';
        const alt = link.querySelector('img')?.alt || text;

        img.alt = alt;
        img.src = previewUrl;
        dialog.classList.toggle('is-loading', !img.complete);
        img.onload = () => dialog.classList.remove('is-loading');

        // Calidad máxima: cuando el original está descargado sustituye a la vista previa.
        if (fullUrl !== previewUrl) {
            const hd = preload(fullUrl);
            const swap = () => {
                if (items[index] === link) img.src = fullUrl;
            };
            hd.complete ? swap() : (hd.onload = swap);
        }

        caption.textContent = text;
        caption.hidden = !text;
        count.textContent = items.length > 1 ? `${index + 1} / ${items.length}` : '';
        original.href = fullUrl;
        prev.hidden = next.hidden = items.length < 2;

        if (items.length > 1) {
            [items[(index + 1) % items.length], items[(index - 1 + items.length) % items.length]].forEach((neighbour) =>
                preload(neighbour.dataset.preview || neighbour.href),
            );
        }
    };

    const open = (link) => {
        const scope = link.closest('[data-gallery]') || document;
        items = [...scope.querySelectorAll('[data-lightbox]')].filter((el) => !el.closest('[hidden]'));
        opener = link;
        show(items.indexOf(link));
        dialog.showModal();
        document.documentElement.classList.add('has-lightbox');
    };

    const close = () => dialog.open && dialog.close();

    triggers.forEach((link) =>
        link.addEventListener('click', (event) => {
            // Ctrl/⌘/Shift/clic central conservan el comportamiento normal (abrir en pestaña).
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
            event.preventDefault();
            open(link);
        }),
    );

    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('has-lightbox');
        img.removeAttribute('src');
        opener?.focus({ preventScroll: true });
    });

    dialog.querySelector('.lightbox__close').addEventListener('click', close);
    prev.addEventListener('click', () => show(index - 1));
    next.addEventListener('click', () => show(index + 1));

    // Un clic en cualquier zona vacía (fondo, barra, bordes) cierra el visor;
    // solo la imagen, los botones, el enlace y el pie de foto lo mantienen abierto.
    dialog.addEventListener('click', (event) => {
        if (!event.target.closest('.lightbox__img, .lightbox__btn, .lightbox__original, .lightbox__caption')) close();
    });

    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }
        if (items.length < 2) return;
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
    });

    // Gestos táctiles: deslizar a los lados cambia de imagen; hacia abajo, cierra.
    let start = null;
    stage.addEventListener('touchstart', (event) => {
        start = event.touches.length === 1 ? { x: event.touches[0].clientX, y: event.touches[0].clientY } : null;
    }, { passive: true });
    stage.addEventListener('touchend', (event) => {
        if (!start) return;
        const dx = event.changedTouches[0].clientX - start.x;
        const dy = event.changedTouches[0].clientY - start.y;
        start = null;

        if (Math.abs(dx) > SWIPE_DISTANCE && Math.abs(dx) > Math.abs(dy) && items.length > 1) {
            show(dx < 0 ? index + 1 : index - 1);
        } else if (dy > CLOSE_SWIPE_DISTANCE && Math.abs(dy) > Math.abs(dx)) {
            close();
        }
    }, { passive: true });
}

export function initGalleryFilters() {
    const bar = document.querySelector('[data-gallery-filters]');
    const grid = document.querySelector('[data-gallery]');
    if (!bar || !grid) return;

    const description = document.querySelector('[data-gallery-desc]');
    const chips = bar.querySelectorAll('[data-filter]');

    bar.hidden = false;

    chips.forEach((chip) =>
        chip.addEventListener('click', () => {
            const filter = chip.dataset.filter;

            chips.forEach((other) => other.setAttribute('aria-pressed', String(other === chip)));
            grid.querySelectorAll('[data-coleccion]').forEach((item) => {
                item.hidden = filter !== 'todas' && item.dataset.coleccion !== filter;
            });

            if (description) {
                const text = filter === 'todas' ? '' : chip.dataset.desc || '';
                description.textContent = text;
                description.hidden = !text;
            }
        }),
    );
}
