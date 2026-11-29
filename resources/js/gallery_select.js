/**
 * Gallery page: click-and-hold para mag-select, multi-select, at selection bar.
 * Upload modal: pre-check ng limits. Walang inline script (CSP script-src 'self');
 * data-attribute driven, kaya ligtas i-import sa app.js kahit sa ibang page.
 */

const HOLD_MS = 500;
const SELECTED_CLASSES = ['border', 'border-3', 'border-primary'];

function onReady(callback) {
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        callback();
        return;
    }

    document.addEventListener('DOMContentLoaded', callback);
}

/* ---------- Gallery selection ---------- */
function initGallerySelect(root) {
    const bar = document.querySelector('[data-selection-bar]');
    const selected = new Set();
    let timer = null;
    let suppressClick = false;

    const syncUi = () => {
        root.querySelectorAll('[data-photo-id]').forEach((item) => {
            const on = selected.has(item.dataset.photoId);

            SELECTED_CLASSES.forEach((cls) => item.classList.toggle(cls, on));
            item.classList.toggle('opacity-75', on);
            item.setAttribute('aria-checked', on ? 'true' : 'false');
            item.querySelector('[data-check]')?.classList.toggle('d-none', !on);
        });

        bar?.classList.toggle('d-none', selected.size === 0);

        document.querySelectorAll('[data-selected-count]').forEach((el) => {
            el.textContent = String(selected.size);
        });

        // Hidden ids[] sa move at delete forms.
        document.querySelectorAll('[data-selected-inputs]').forEach((container) => {
            const inputs = [...selected].map((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;

                return input;
            });

            container.replaceChildren(...inputs);
        });
    };

    const toggle = (item) => {
        const id = item.dataset.photoId;

        if (selected.has(id)) {
            selected.delete(id);
        } else {
            selected.add(id);
        }

        syncUi();
    };

    const clearAll = () => {
        selected.clear();
        syncUi();
    };

    const cancelHold = () => {
        window.clearTimeout(timer);
        timer = null;
    };

    root.addEventListener('pointerdown', (event) => {
        const item = event.target.closest('[data-photo-id]');

        if (!item || (event.pointerType === 'mouse' && event.button !== 0)) {
            return;
        }

        suppressClick = false;
        cancelHold();
        timer = window.setTimeout(() => {
            timer = null;
            suppressClick = true;
            toggle(item);
        }, HOLD_MS);
    });

    ['pointerup', 'pointerleave', 'pointercancel'].forEach((name) => {
        root.addEventListener(name, cancelHold);
    });

    root.addEventListener('click', (event) => {
        const item = event.target.closest('[data-photo-id]');

        if (!item) {
            return;
        }

        // Katatapos lang ng click-and-hold: huwag i-toggle ulit.
        if (suppressClick) {
            suppressClick = false;
            event.preventDefault();
            return;
        }

        // Kapag may napili na, ang simpleng click ay nagto-toggle.
        if (selected.size > 0) {
            toggle(item);
        }
    });

    // Iwas context menu habang naka-hold (touch).
    root.addEventListener('contextmenu', (event) => {
        if (timer !== null || suppressClick) {
            event.preventDefault();
        }
    });

    // Keyboard: Space o Enter.
    root.addEventListener('keydown', (event) => {
        const item = event.target.closest?.('[data-photo-id]');

        if (!item || event.target !== item) {
            return;
        }

        if (event.key === ' ' || event.key === 'Enter') {
            event.preventDefault();
            toggle(item);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && selected.size > 0 && !document.querySelector('.modal.show')) {
            clearAll();
        }
    });

    document.querySelector('[data-selection-clear]')?.addEventListener('click', clearAll);

    syncUi();
}

/* ---------- Upload modal: pre-check ng limits (ang server pa rin ang authority) ---------- */
function initUploadLimits(input) {
    input.addEventListener('change', () => {
        const feedback = input.closest('form')?.querySelector('[data-upload-feedback]');
        const files = [...input.files];

        const maxFiles = parseInt(input.dataset.maxFiles ?? '0', 10);
        const maxTotal = parseFloat(input.dataset.maxTotalMb ?? '0') * 1024 * 1024;
        const maxFile = parseFloat(input.dataset.maxFileMb ?? '0') * 1024 * 1024;

        let message = '';

        if (maxFiles > 0 && files.length > maxFiles) {
            message = `You can upload up to ${maxFiles} photos at a time.`;
        } else if (maxFile > 0 && files.some((file) => file.size > maxFile)) {
            message = `Each photo must not be larger than ${input.dataset.maxFileMb} MB.`;
        } else if (maxTotal > 0 && files.reduce((sum, file) => sum + file.size, 0) > maxTotal) {
            message = `The total size must not be larger than ${input.dataset.maxTotalMb} MB.`;
        }

        if (message !== '') {
            input.value = '';
        }

        if (feedback) {
            feedback.textContent = message;
            feedback.classList.toggle('d-none', message === '');
        }
    });
}

onReady(() => {
    const gallery = document.querySelector('[data-gallery]');

    if (gallery) {
        initGallerySelect(gallery);
    }

    document.querySelectorAll('input[type="file"][data-max-files]').forEach(initUploadLimits);
});