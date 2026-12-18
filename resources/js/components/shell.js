export function initShellNavigation() {
    const drawer = document.getElementById('mobile-nav-drawer');
    const openBtn = document.getElementById('mobile-nav-open');
    const closeBtn = document.getElementById('mobile-nav-close');
    const backdrop = document.getElementById('mobile-nav-backdrop');

    const openDrawer = () => {
        if (!drawer || !backdrop) {
            return;
        }
        drawer.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
        openBtn?.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
        closeBtn?.focus();
    };

    const closeDrawer = () => {
        if (!drawer || !backdrop) {
            return;
        }
        drawer.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
        openBtn?.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden');
        openBtn?.focus();
    };

    openBtn?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer && !drawer.classList.contains('-translate-x-full')) {
            closeDrawer();
        }
    });

    // Toggle ciutkan/lebarkan sidebar desktop dengan ikon dan posisi logout tetap
    const sidebar = document.getElementById('desktop-sidebar');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    const collapseIcon = document.getElementById('sidebar-collapse-icon');
    const brandBlock = document.getElementById('sidebar-brand-block');

    if (sidebar && collapseBtn) {
        const applyState = (collapsed) => {
            sidebar.classList.toggle('w-20', collapsed);
            sidebar.classList.toggle('w-64', !collapsed);

            sidebar.querySelectorAll('[data-sidebar-label]').forEach((el) => {
                el.classList.toggle('hidden', collapsed);
            });

            if (brandBlock) {
                brandBlock.classList.toggle('hidden', collapsed);
            }
            collapseBtn.classList.toggle('mx-auto', collapsed);

            sidebar.querySelectorAll('[data-sidebar-link]').forEach((link) => {
                link.classList.toggle('justify-center', collapsed);
                link.classList.toggle('px-2', collapsed);
                link.classList.toggle('px-3', !collapsed);
            });

            if (collapseIcon) {
                collapseIcon.classList.toggle('rotate-180', collapsed);
            }

            collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            collapseBtn.setAttribute('aria-label', collapsed ? 'Lebarkan bilah samping' : 'Ciutkan bilah samping');
            collapseBtn.setAttribute('title', collapsed ? 'Lebarkan bilah samping' : 'Ciutkan bilah samping');
        };

        const saved = localStorage.getItem('amanah_sidebar_collapsed') === '1';
        applyState(saved);

        collapseBtn.addEventListener('click', () => {
            const next = !sidebar.classList.contains('w-20');
            localStorage.setItem('amanah_sidebar_collapsed', next ? '1' : '0');
            applyState(next);
        });
    }
}
