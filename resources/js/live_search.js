/**
 * Live search at maliliit na helper para sa admin pages.
 * Walang inline script (CSP script-src 'self'). Lahat ay data-attribute driven,
 * kaya ligtas i-import sa app.js kahit sa ibang page.
 *
 * data-live-params (opsyonal): comma-separated na query params na pag-aari ng form.
 * Gamit kapag higit sa isa ang live search sa page: sariling params lang ang pinapalitan sa URL.
 */

const DEBOUNCE_MS = 300;

function onReady(callback) {
    if (document.readyState === 'complete') {
        callback();
        return;
    }

    document.addEventListener('DOMContentLoaded', callback);
}

/* ---------- Live search / filter / pagination (walang reload) ---------- */
function initLiveSearch(form) {
    const target = document.querySelector(form.dataset.liveTarget ?? '');

    if (!target) {
        return;
    }

    const ownedParams = (form.dataset.liveParams ?? '')
        .split(',')
        .map((name) => name.trim())
        .filter((name) => name !== '');

    let timer = null;
    let controller = null;

    // Kasalukuyang URL ng page, na ang sariling params lang ang pinalitan ng galing sa source.
    const mergeOwned = (source) => {
        if (ownedParams.length === 0) {
            return source;
        }

        const url = new URL(source.toString());
        url.search = window.location.search;

        ownedParams.forEach((name) => {
            url.searchParams.delete(name);

            if (source.searchParams.has(name)) {
                url.searchParams.set(name, source.searchParams.get(name));
            }
        });

        return url;
    };

    const buildUrl = () => {
        const url = new URL(form.action, window.location.href);
        url.search = '';

        new FormData(form).forEach((value, key) => {
            if (typeof value === 'string' && value.trim() !== '') {
                url.searchParams.set(key, value.trim());
            }
        });

        return mergeOwned(url);
    };

    const load = async (url) => {
        if (controller) {
            controller.abort();
        }

        controller = new AbortController();
        target.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                credentials: 'same-origin',
                signal: controller.signal,
            });

            // Na-redirect (hal. nag-expire ang session): i-reload para sa tamang login page.
            if (response.redirected) {
                window.location.reload();
                return;
            }

            if (!response.ok) {
                return;
            }

            target.innerHTML = await response.text();

            // Muling i-merge: baka nabago na ng kabilang section ang URL habang naghihintay.
            const next = mergeOwned(url);
            window.history.replaceState(null, '', next.pathname + next.search);
        } catch (error) {
            // AbortError (napalitan ng mas bagong request) at network errors: iwanan ang kasalukuyang table.
        } finally {
            target.removeAttribute('aria-busy');
        }
    };

    form.addEventListener('input', (event) => {
        if (event.target.type !== 'search') {
            return;
        }

        window.clearTimeout(timer);
        timer = window.setTimeout(() => load(buildUrl()), DEBOUNCE_MS);
    });

    form.addEventListener('change', (event) => {
        if (event.target.tagName === 'SELECT') {
            load(buildUrl());
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(timer);
        load(buildUrl());
    });

    form.querySelector('[data-live-reset]')?.addEventListener('click', () => {
        form.querySelectorAll('input[type="search"]').forEach((input) => {
            input.value = '';
        });
        form.querySelectorAll('select').forEach((select) => {
            select.selectedIndex = 0;
        });
        load(buildUrl());
    });

    // Pagination links sa loob ng results.
    target.addEventListener('click', (event) => {
        const link = event.target.closest('a.page-link');

        if (!link || !link.href) {
            return;
        }

        const url = new URL(link.href, window.location.href);

        if (url.origin !== window.location.origin) {
            return;
        }

        event.preventDefault();
        load(mergeOwned(url));
    });
}

/* ---------- Edit modal: punan ang form mula sa data-attributes ng button ---------- */
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-fill-form]');

    if (!trigger) {
        return;
    }

    const form = document.querySelector(trigger.dataset.fillForm);

    if (!form) {
        return;
    }

    let values = {};

    try {
        values = JSON.parse(trigger.dataset.fillValues ?? '{}');
    } catch (error) {
        values = {};
    }

    Object.entries(values).forEach(([name, value]) => {
        const field = form.elements.namedItem(name);

        if (field && field.type !== 'file') {
            field.value = value ?? '';
        }
    });

    if (trigger.dataset.fillAction) {
        form.action = trigger.dataset.fillAction;
    }

    form.querySelectorAll('input[type="file"]').forEach((input) => {
        input.value = '';
    });
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    form.querySelectorAll('.invalid-feedback').forEach((el) => el.remove());
});

/* ---------- Isang click lang sa submit ---------- */
function setFormLocked(form, locked) {
    const buttons = [...form.querySelectorAll('button[type="submit"]')];

    if (form.id) {
        buttons.push(...document.querySelectorAll(`button[type="submit"][form="${CSS.escape(form.id)}"]`));
    }

    buttons.forEach((button) => {
        if (locked) {
            button.dataset.label = button.textContent;
            button.textContent = 'processing..';
            button.disabled = true;
        } else if (button.dataset.label) {
            // Ang mga button lang na tayo ang nag-lock ang ibinabalik. Hindi nagagalaw ang
            // sadyang naka-disable mula sa server (hal. walang area).
            button.textContent = button.dataset.label;
            button.disabled = false;
            delete button.dataset.label;
        }
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-lock-on-submit')) {
        return;
    }

    if (form.dataset.locked === '1') {
        event.preventDefault();
        return;
    }

    form.dataset.locked = '1';
    setFormLocked(form, true);
});

// Back-button (bfcache): ibalik ang mga button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-lock-on-submit]').forEach((form) => {
        form.dataset.locked = '0';
        setFormLocked(form, false);
    });
});

onReady(() => {
    document.querySelectorAll('form[data-live-search]').forEach(initLiveSearch);

    // Buksan muli ang modal na nag-fail sa validation (hidden trigger na may data-bs-toggle="modal").
    document.querySelectorAll('[data-auto-open]').forEach((trigger) => trigger.click());
});