// Walang inline script. Ang backend ang source of truth; ang timer dito ay para sa UX lang.

function formatTime(total) {
    const minutes = String(Math.floor(total / 60)).padStart(2, '0');
    const seconds = String(total % 60).padStart(2, '0');

    return `${minutes}:${seconds}`;
}

// Isang click lang: i-disable ang mga button at ipakita ang 'processing..'.
function initSingleSubmit() {
    const forms = document.querySelectorAll('form[data-single-submit]');

    if (forms.length === 0) {
        return;
    }

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = '1';

            document.querySelectorAll('[data-submit-lock]').forEach((button) => {
                button.dataset.originalText = button.textContent;
                button.disabled = true;
            });

            if (event.submitter) {
                event.submitter.textContent = 'processing..';
            }
        });
    });

    // Back-forward cache: ibalik sa dati ang mga button.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        forms.forEach((form) => {
            delete form.dataset.submitting;
        });

        document.querySelectorAll('[data-submit-lock]').forEach((button) => {
            if (button.dataset.originalText) {
                button.textContent = button.dataset.originalText;
            }
            button.disabled = false;
        });
    });
}

function expire(modal, mode) {
    if (mode === 'reopen-password') {
        // Lumagpas ang window ng Modal 2: ibalik sa Modal 1.
        const open = document.querySelector('[data-succession-open="password"]');
        const close = modal.querySelector('[data-modal-close]');

        modal.addEventListener('hidden.bs.modal', () => open?.click(), { once: true });
        close?.click();
        return;
    }

    if (mode === 'cancel') {
        // Lumagpas ang window ng Modal 3: cancel (MSG_REG_CANCELLED).
        document.getElementById('succession-cancel-form')?.requestSubmit();
    }
}

function initTimers() {
    document.querySelectorAll('[data-timer][data-remaining-seconds]').forEach((element) => {
        const remaining = parseInt(element.dataset.remainingSeconds, 10);

        if (!Number.isFinite(remaining)) {
            return;
        }

        const modal = element.closest('.modal');
        const label = element.querySelector('[data-timer-label]');
        const deadline = Date.now() + remaining * 1000;

        const tick = () => {
            const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));

            if (label) {
                label.textContent = formatTime(left);
            }

            if (left <= 0) {
                clearInterval(handle);
                if (modal) {
                    expire(modal, element.dataset.onExpire);
                }
            }
        };

        const handle = setInterval(tick, 1000);
        tick();
    });
}

function initAutoOpen() {
    const root = document.querySelector('[data-succession]');
    const target = root?.dataset.openModal;

    if (target) {
        document.querySelector(`[data-succession-open="${target}"]`)?.click();
    }
}

initSingleSubmit();
initTimers();
initAutoOpen();