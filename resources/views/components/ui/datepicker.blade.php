@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => '',
    'placeholder' => 'Pilih tanggal',
    'required' => false,
    'allowClear' => false,
    'error' => null,
])

@php
    $componentId = $id ?? 'dp-' . str_replace(['[', ']', '.'], '-', $name);
    $rawValue = (string) old($name, $value ?? '');
    $displayValue = '';
    if ($rawValue !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawValue)) {
        $displayValue = \Carbon\Carbon::parse($rawValue)->translatedFormat('d M Y');
    }
@endphp

<div class="w-full relative" data-datepicker-root data-allow-clear="{{ $allowClear ? 'true' : 'false' }}">
    @if($label)
        <label for="{{ $componentId }}-trigger" class="block text-sm font-medium text-[#0F291E] mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-[#DC2626]" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input
        type="hidden"
        name="{{ $name }}"
        value="{{ $rawValue }}"
        data-datepicker-input
        @if($required) required @endif
    >

    <button
        type="button"
        id="{{ $componentId }}-trigger"
        data-datepicker-trigger
        aria-haspopup="dialog"
        aria-expanded="false"
        aria-invalid="{{ $error ? 'true' : 'false' }}"
        class="field-input flex items-center justify-between gap-2 text-left"
    >
        <span data-datepicker-display class="font-mono-num text-sm truncate {{ $displayValue === '' ? 'text-[#527062]' : 'text-[#0F291E]' }}">
            {{ $displayValue !== '' ? $displayValue : $placeholder }}
        </span>
        <svg class="w-4 h-4 shrink-0 text-[#335244]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
        </svg>
    </button>

    <div
        data-datepicker-panel
        role="dialog"
        aria-label="Pilih tanggal"
        class="hidden absolute left-0 mt-1.5 z-[250] w-72 max-w-[calc(100vw-2rem)] rounded-2xl border border-[#C7DEC9] bg-white p-3.5 shadow-lg"
    >
        <div class="flex items-center justify-between gap-2 mb-3">
            <button
                type="button"
                data-dp-prev
                aria-label="Bulan sebelumnya"
                class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg hover:bg-[#E1EFE4] text-[#0F291E]"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                </svg>
            </button>
            <span data-dp-month-label class="text-sm font-bold text-[#0F291E]"></span>
            <button
                type="button"
                data-dp-next
                aria-label="Bulan berikutnya"
                class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg hover:bg-[#E1EFE4] text-[#0F291E]"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
            </button>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-[#527062] mb-1.5">
            <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
        </div>

        <div data-dp-grid class="grid grid-cols-7 gap-1 text-center"></div>

        <div class="mt-3 pt-2.5 border-t border-[#E1EFE4] flex items-center justify-between gap-2">
            <button type="button" data-dp-today class="text-xs font-semibold text-[#047857] hover:underline px-1.5 py-1">
                Hari Ini
            </button>
            @if($allowClear)
                <button type="button" data-dp-clear class="text-xs font-semibold text-[#DC2626] hover:underline px-1.5 py-1">
                    Kosongkan
                </button>
            @endif
        </div>
    </div>

    @if($error)
        <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $error }}</p>
    @endif
</div>
