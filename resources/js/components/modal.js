export function initConfirmModal() {
    const backdrop = document.getElementById('amanah-confirm-modal');
    if (!backdrop) {
        return;
    }

    const dialog = backdrop.querySelector('[data-modal-dialog]');
    const titleEl = backdrop.querySelector('[data-modal-title]');
    const messageEl = backdrop.querySelector('[data-modal-message]');
    const summaryEl = backdrop.querySelector('[data-modal-summary]');
    const confirmBtn = backdrop.querySelector('[data-modal-confirm]');
    const cancelBtn = backdrop.querySelector('[data-modal-cancel]');
    const closeBtn = backdrop.querySelector('[data-modal-close]');

    let lastFocused = null;
    let pendingAction = null;

    const getFocusable = () =>
        Array.from(
            dialog.querySelectorAll('button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])'),
        );

    const close = () => {
        backdrop.classList.add('hidden');
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        pendingAction = null;
        if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus();
        }
        lastFocused = null;
    };

    const open = ({ title, message, summaryHtml = '', confirmLabel = 'Ya, Lanjutkan', variant = 'primary', onConfirm }) => {
        lastFocused = document.activeElement;
        titleEl.textContent = title || 'Konfirmasi Tindakan';
        messageEl.textContent = message || 'Pastikan data sudah benar sebelum melanjutkan.';

        if (summaryHtml) {
            summaryEl.innerHTML = summaryHtml;
            summaryEl.classList.remove('hidden');
        } else {
            summaryEl.innerHTML = '';
            summaryEl.classList.add('hidden');
        }

        confirmBtn.textContent = confirmLabel;
        confirmBtn.className = `btn-base ${variant === 'danger' ? 'btn-danger' : variant === 'accent' ? 'btn-accent' : 'btn-primary'}`;

        pendingAction = onConfirm;
        backdrop.classList.remove('hidden');
        backdrop.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');

        requestAnimationFrame(() => {
            cancelBtn.focus();
        });
    };

    confirmBtn.addEventListener('click', () => {
        const action = pendingAction;
        close();
        if (typeof action === 'function') {
            action();
        }
    });

    cancelBtn.addEventListener('click', close);
    closeBtn.addEventListener('click', close);

    backdrop.addEventListener('click', (event) => {
        if (event.target === backdrop) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (backdrop.classList.contains('hidden')) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        if (event.key === 'Tab') {
            const focusables = getFocusable();
            if (focusables.length === 0) {
                return;
            }
            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // Delegasi untuk seluruh form/tombol yang memakai atribut data-confirm-title
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmTitle) {
            return;
        }

        if (form.dataset.confirmed === 'true') {
            form.dataset.confirmed = '';
            return;
        }

        event.preventDefault();

        const summaryText = form.dataset.confirmSummary || '';
        open({
            title: form.dataset.confirmTitle,
            message: form.dataset.confirmMessage || 'Apakah Anda yakin ingin melanjutkan?',
            summaryHtml: summaryText ? `<p class="text-sm font-medium text-neutral-800">${summaryText}</p>` : '',
            confirmLabel: form.dataset.confirmLabel || 'Ya, Lanjutkan',
            variant: form.dataset.confirmVariant || 'primary',
            onConfirm: () => {
                form.dataset.confirmed = 'true';
                form.requestSubmit();
            },
        });
    });

    window.AmanahModal = { confirm: open, close };
}
