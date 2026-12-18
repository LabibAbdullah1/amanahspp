const BULAN_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const BULAN_SINGKAT = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];

export function initDatepickers() {
    const closeAll = (except = null) => {
        document.querySelectorAll('[data-datepicker-root]').forEach((root) => {
            if (root === except) {
                return;
            }
            const panel = root.querySelector('[data-datepicker-panel]');
            const trigger = root.querySelector('[data-datepicker-trigger]');
            if (panel && !panel.classList.contains('hidden')) {
                panel.classList.add('hidden');
                trigger?.setAttribute('aria-expanded', 'false');
            }
        });
    };

    const pad = (n) => String(n).padStart(2, '0');

    const formatIso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

    const formatDisplay = (iso) => {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) {
            return '';
        }
        const [y, m, d] = iso.split('-').map(Number);
        return `${pad(d)} ${BULAN_SINGKAT[m - 1]} ${y}`;
    };

    document.querySelectorAll('[data-datepicker-root]').forEach((root) => {
        const trigger = root.querySelector('[data-datepicker-trigger]');
        const panel = root.querySelector('[data-datepicker-panel]');
        const hiddenInput = root.querySelector('[data-datepicker-input]');
        const displayEl = root.querySelector('[data-datepicker-display]');
        const monthLabel = root.querySelector('[data-dp-month-label]');
        const gridEl = root.querySelector('[data-dp-grid]');
        const prevBtn = root.querySelector('[data-dp-prev]');
        const nextBtn = root.querySelector('[data-dp-next]');
        const todayBtn = root.querySelector('[data-dp-today]');
        const clearBtn = root.querySelector('[data-dp-clear]');

        if (!trigger || !panel || !hiddenInput || !gridEl) {
            return;
        }

        const placeholder = displayEl?.textContent.trim() || 'Pilih tanggal';
        const today = new Date();
        let viewYear = today.getFullYear();
        let viewMonth = today.getMonth();

        if (/^\d{4}-\d{2}-\d{2}$/.test(hiddenInput.value)) {
            const [y, m] = hiddenInput.value.split('-').map(Number);
            viewYear = y;
            viewMonth = m - 1;
        }

        const render = () => {
            if (monthLabel) {
                monthLabel.textContent = `${BULAN_ID[viewMonth]} ${viewYear}`;
            }

            gridEl.innerHTML = '';
            const firstDay = new Date(viewYear, viewMonth, 1).getDay();
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const todayIso = formatIso(today);
            const selectedIso = hiddenInput.value;

            for (let i = 0; i < firstDay; i++) {
                gridEl.appendChild(document.createElement('span'));
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const iso = `${viewYear}-${pad(viewMonth + 1)}-${pad(day)}`;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = String(day);

                const isSelected = iso === selectedIso;
                const isToday = iso === todayIso;

                btn.className = `h-8 w-8 mx-auto rounded-lg font-mono-num text-xs font-medium flex items-center justify-center transition-colors ${
                    isSelected
                        ? 'bg-[#047857] text-white font-bold'
                        : isToday
                          ? 'bg-[#D1FAE5] text-[#064E3B] font-bold hover:bg-[#A7F3D0]'
                          : 'text-[#0F291E] hover:bg-[#E1EFE4]'
                }`;

                btn.addEventListener('click', () => {
                    hiddenInput.value = iso;
                    if (displayEl) {
                        displayEl.textContent = formatDisplay(iso);
                        displayEl.classList.remove('text-[#527062]');
                        displayEl.classList.add('text-[#0F291E]');
                    }
                    panel.classList.add('hidden');
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.focus();
                });

                gridEl.appendChild(btn);
            }
        };

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const willOpen = panel.classList.contains('hidden');
            closeAll(root);
            if (willOpen) {
                render();
                panel.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
            } else {
                panel.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        prevBtn?.addEventListener('click', (event) => {
            event.stopPropagation();
            viewMonth -= 1;
            if (viewMonth < 0) {
                viewMonth = 11;
                viewYear -= 1;
            }
            render();
        });

        nextBtn?.addEventListener('click', (event) => {
            event.stopPropagation();
            viewMonth += 1;
            if (viewMonth > 11) {
                viewMonth = 0;
                viewYear += 1;
            }
            render();
        });

        todayBtn?.addEventListener('click', () => {
            const now = new Date();
            const iso = formatIso(now);
            viewYear = now.getFullYear();
            viewMonth = now.getMonth();
            hiddenInput.value = iso;
            if (displayEl) {
                displayEl.textContent = formatDisplay(iso);
                displayEl.classList.remove('text-[#527062]');
                displayEl.classList.add('text-[#0F291E]');
            }
            panel.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.focus();
        });

        clearBtn?.addEventListener('click', () => {
            hiddenInput.value = '';
            if (displayEl) {
                displayEl.textContent = placeholder;
                displayEl.classList.add('text-[#527062]');
                displayEl.classList.remove('text-[#0F291E]');
            }
            panel.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.focus();
        });
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || !event.target.closest('[data-datepicker-root]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });
}
