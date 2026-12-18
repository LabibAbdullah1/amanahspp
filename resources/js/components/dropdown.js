export function initDropdowns() {
    const closeAll = (except = null) => {
        document.querySelectorAll('[data-dropdown-root]').forEach((root) => {
            if (root === except) {
                return;
            }
            const trigger = root.querySelector('[data-dropdown-trigger]');
            const panel = root.querySelector('[data-dropdown-panel]');
            if (trigger && panel && !panel.classList.contains('hidden')) {
                panel.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    };

    document.querySelectorAll('[data-dropdown-root]').forEach((root) => {
        const trigger = root.querySelector('[data-dropdown-trigger]');
        const panel = root.querySelector('[data-dropdown-panel]');
        const labelEl = root.querySelector('[data-dropdown-label]');
        const hiddenInput = root.querySelector('[data-dropdown-input]');
        const searchInput = root.querySelector('[data-dropdown-search]');
        const options = Array.from(root.querySelectorAll('[data-dropdown-option]'));
        const isAutoSubmit = root.dataset.autoSubmit === 'true';

        if (!trigger || !panel) {
            return;
        }

        const visibleOptions = () => options.filter((opt) => !opt.classList.contains('hidden'));

        const openPanel = () => {
            closeAll(root);
            panel.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');

            if (searchInput) {
                searchInput.value = '';
                options.forEach((opt) => opt.classList.remove('hidden'));
                requestAnimationFrame(() => searchInput.focus());
            } else {
                const selected = options.find((opt) => opt.getAttribute('aria-selected') === 'true') || visibleOptions()[0];
                if (selected) {
                    requestAnimationFrame(() => selected.focus());
                }
            }
        };

        const closePanel = (returnFocus = false) => {
            panel.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
            if (returnFocus) {
                trigger.focus();
            }
        };

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            if (panel.classList.contains('hidden')) {
                openPanel();
            } else {
                closePanel();
            }
        });

        trigger.addEventListener('keydown', (event) => {
            if (['ArrowDown', 'Enter', ' '].includes(event.key)) {
                event.preventDefault();
                openPanel();
            }
        });

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const q = searchInput.value.trim().toLowerCase();
                options.forEach((opt) => {
                    const text = opt.textContent.toLowerCase();
                    opt.classList.toggle('hidden', q !== '' && !text.includes(q));
                });
            });

            searchInput.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    visibleOptions()[0]?.focus();
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    closePanel(true);
                }
            });
        }

        options.forEach((option) => {
            option.addEventListener('click', () => {
                const value = option.dataset.value ?? '';
                const text = option.dataset.label || option.textContent.trim();

                if (hiddenInput) {
                    hiddenInput.value = value;
                    hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                }

                if (labelEl) {
                    labelEl.textContent = text;
                }

                options.forEach((opt) => {
                    const active = opt === option;
                    opt.setAttribute('aria-selected', active ? 'true' : 'false');
                    opt.classList.toggle('bg-[#D1FAE5]', active);
                    opt.classList.toggle('font-semibold', active);
                    opt.classList.toggle('text-[#064E3B]', active);
                });

                closePanel(true);

                if (isAutoSubmit && hiddenInput?.form) {
                    hiddenInput.form.submit();
                }
            });

            option.addEventListener('keydown', (event) => {
                const list = visibleOptions();
                const idx = list.indexOf(option);

                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    list[(idx + 1) % list.length]?.focus();
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (idx === 0 && searchInput) {
                        searchInput.focus();
                    } else {
                        list[(idx - 1 + list.length) % list.length]?.focus();
                    }
                } else if (event.key === 'Home') {
                    event.preventDefault();
                    list[0]?.focus();
                } else if (event.key === 'End') {
                    event.preventDefault();
                    list[list.length - 1]?.focus();
                } else if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    option.click();
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    closePanel(true);
                }
            });
        });
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || !event.target.closest('[data-dropdown-root]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });
}
