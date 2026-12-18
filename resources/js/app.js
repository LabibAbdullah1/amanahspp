import { initToastSystem } from './components/toast';
import { initConfirmModal } from './components/modal';
import { initDropdowns } from './components/dropdown';
import { initShellNavigation } from './components/shell';
import { initDatepickers } from './components/datepicker';

document.addEventListener('DOMContentLoaded', () => {
    initToastSystem();
    initConfirmModal();
    initDropdowns();
    initShellNavigation();
    initDatepickers();
});

// Paksa muat ulang jika halaman terautentikasi dipulihkan dari bfcache setelah logout.
window.addEventListener('pageshow', (event) => {
    if (event.persisted && document.querySelector('meta[name="auth-session"]')) {
        window.location.reload();
    }
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
