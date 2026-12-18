export function initToastSystem() {
    const container = document.getElementById('amanah-toast-container');
    if (!container) {
        return;
    }

    const icons = {
        success: '<svg class="w-5 h-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" /></svg>',
        error: '<svg class="w-5 h-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" /></svg>',
        info: '<svg class="w-5 h-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" /></svg>',
    };

    const show = (message, type = 'info', duration = 5000) => {
        if (!message) {
            return;
        }

        const toast = document.createElement('div');
        const paletteClass =
            type === 'success'
                ? 'border-green-700 bg-green-50 text-green-900'
                : type === 'error'
                  ? 'border-red-700 bg-red-50 text-red-900'
                  : 'border-green-800 bg-green-50 text-green-950';

        toast.className = `pointer-events-auto flex items-start gap-3 rounded-xl border-l-4 px-4 py-3 shadow-lg transition-all duration-200 ${paletteClass}`;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

        const iconWrap = document.createElement('span');
        iconWrap.innerHTML = icons[type] ?? icons.info;

        const textWrap = document.createElement('p');
        textWrap.className = 'text-sm font-medium leading-snug flex-1';
        textWrap.textContent = message;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'min-h-[44px] min-w-[44px] -mr-2 -mt-2 inline-flex items-center justify-center rounded-md hover:bg-black/5';
        closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
        closeBtn.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" /></svg>';

        let timer = null;
        const dismiss = () => {
            if (timer) {
                clearTimeout(timer);
            }
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-6px)';
            setTimeout(() => toast.remove(), 180);
        };

        closeBtn.addEventListener('click', dismiss);

        if (duration > 0) {
            timer = setTimeout(dismiss, duration);
            toast.addEventListener('mouseenter', () => timer && clearTimeout(timer));
            toast.addEventListener('mouseleave', () => {
                timer = setTimeout(dismiss, 2500);
            });
        }

        toast.append(iconWrap, textWrap, closeBtn);
        container.appendChild(toast);
    };

    window.AmanahToast = { show };

    container.querySelectorAll('[data-initial-toast]').forEach((node) => {
        const msg = node.dataset.message;
        const type = node.dataset.type || 'info';
        node.remove();
        show(msg, type);
    });
}
