@props([
    'name',
    'id' => null,
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => 'Pilih opsi',
    'searchable' => false,
    'autoSubmit' => false,
    'required' => false,
    'error' => null,
])

@php
    $componentId = $id ?? 'dd-' . str_replace(['[', ']', '.'], '-', $name);
    $selectedValue = (string) old($name, $selected ?? '');
    $selectedLabel = $placeholder;
    foreach ($options as $val => $text) {
        if ((string) $val === $selectedValue) {
            $selectedLabel = $text;
            break;
        }
    }
@endphp

<div class="w-full" data-dropdown-root data-auto-submit="{{ $autoSubmit ? 'true' : 'false' }}">
    @if($label)
        <label for="{{ $componentId }}-trigger" class="block text-sm font-medium text-[#0F291E] mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-[#DC2626]" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input type="hidden" name="{{ $name }}" value="{{ $selectedValue }}" data-dropdown-input>

    <div class="relative">
        <button
            type="button"
            id="{{ $componentId }}-trigger"
            data-dropdown-trigger
            aria-haspopup="listbox"
            aria-expanded="false"
            aria-controls="{{ $componentId }}-panel"
            aria-invalid="{{ $error ? 'true' : 'false' }}"
            class="field-input flex items-center justify-between gap-2 text-left"
        >
            <span data-dropdown-label class="truncate {{ $selectedValue === '' ? 'text-[#527062]' : 'text-[#0F291E]' }}">
                {{ $selectedLabel }}
            </span>
            <svg class="w-4 h-4 shrink-0 text-[#335244]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </button>

        <div
            id="{{ $componentId }}-panel"
            data-dropdown-panel
            role="listbox"
            class="hidden absolute left-0 right-0 mt-1.5 z-[250] rounded-xl border border-[#C7DEC9] bg-white p-1.5 shadow-lg max-h-64 overflow-y-auto"
        >
            @if($searchable)
                <div class="p-1.5 pb-2 border-b border-[#C7DEC9] mb-1">
                    <input
                        type="search"
                        data-dropdown-search
                        placeholder="Cari..."
                        aria-label="Cari opsi {{ $label ?? $name }}"
                        class="w-full min-h-[44px] px-2.5 py-1.5 text-sm rounded-lg border border-[#9FC4A8] bg-[#F4FAF6] text-[#0F291E] focus:border-[#047857] focus:outline-none focus:ring-2 focus:ring-[#047857]/25"
                    >
                </div>
            @endif

            @forelse($options as $val => $text)
                @php $isSelected = (string) $val === $selectedValue; @endphp
                <button
                    type="button"
                    role="option"
                    data-dropdown-option
                    data-value="{{ $val }}"
                    data-label="{{ $text }}"
                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                    class="w-full min-h-[44px] px-3 py-2 rounded-lg text-left text-sm flex items-center justify-between gap-2 transition-colors hover:bg-[#E1EFE4] hover:text-[#0F291E] focus:bg-[#E1EFE4] focus:outline-none {{ $isSelected ? 'bg-[#D1FAE5] font-semibold text-[#064E3B]' : 'text-[#0F291E]' }}"
                >
                    <span class="truncate">{{ $text }}</span>
                    @if($isSelected)
                        <svg class="w-4 h-4 shrink-0 text-[#047857]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                        </svg>
                    @endif
                </button>
            @empty
                <p class="px-3 py-2 text-sm text-[#6E6E6E]">Tidak ada pilihan tersedia.</p>
            @endforelse
        </div>
    </div>

    @if($error)
        <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $error }}</p>
    @endif
</div>
