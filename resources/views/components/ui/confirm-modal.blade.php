<div
    id="amanah-confirm-modal"
    class="hidden fixed inset-0 z-[300] flex items-center justify-center p-4 bg-black/50"
    aria-hidden="true"
>
    <div
        data-modal-dialog
        role="dialog"
        aria-modal="true"
        aria-labelledby="amanah-modal-title"
        class="w-full max-w-md rounded-2xl border border-[#C7DEC9] bg-white p-6 shadow-xl"
    >
        <div class="flex items-start justify-between gap-3">
            <h2 id="amanah-modal-title" data-modal-title class="text-lg font-bold text-[#0F291E]">
                Konfirmasi Tindakan
            </h2>
            <button
                type="button"
                data-modal-close
                aria-label="Tutup dialog konfirmasi"
                class="min-h-[44px] min-w-[44px] -mr-2 -mt-2 inline-flex items-center justify-center rounded-lg text-[#335244] hover:bg-[#E1EFE4]"
            >
                <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>

        <p data-modal-message class="mt-2 text-sm text-[#335244] leading-relaxed"></p>

        <div data-modal-summary class="hidden mt-4 rounded-lg border border-[#D5E2D8] bg-[#F5F8F5] p-3.5"></div>

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
            <button type="button" data-modal-cancel class="btn-base btn-secondary w-full sm:w-auto">
                Batal
            </button>
            <button type="button" data-modal-confirm class="btn-base btn-primary w-full sm:w-auto">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>
