<div
    id="amanah-toast-container"
    aria-live="polite"
    aria-atomic="true"
    class="pointer-events-none fixed top-4 right-4 left-4 sm:left-auto sm:w-96 z-[500] flex flex-col gap-2.5 no-print"
>
    @if(session('toast_success'))
        <div data-initial-toast data-type="success" data-message="{{ session('toast_success') }}"></div>
    @endif

    @if(session('toast_error'))
        <div data-initial-toast data-type="error" data-message="{{ session('toast_error') }}"></div>
    @endif

    @if(session('toast_info'))
        <div data-initial-toast data-type="info" data-message="{{ session('toast_info') }}"></div>
    @endif
</div>
