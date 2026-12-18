@props([
    'name',
    'id' => null,
    'label',
    'description' => null,
    'value' => '1',
    'checked' => false,
])

@php
    $inputId = $id ?? 'chk-' . str_replace(['[', ']', '.'], '-', $name);
    $isChecked = (bool) old($name, $checked);
@endphp

<label for="{{ $inputId }}" class="inline-flex items-start gap-3 cursor-pointer select-none group">
    <span class="relative flex items-center justify-center mt-0.5 shrink-0">
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="checkbox"
            value="{{ $value }}"
            {{ $isChecked ? 'checked' : '' }}
            class="peer sr-only"
        >
        <span
            aria-hidden="true"
            class="flex h-5 w-5 items-center justify-center rounded-md border-[1.5px] border-[#9FC4A8] bg-white transition-colors peer-checked:border-[#047857] peer-checked:bg-[#047857] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#047857] group-hover:border-[#047857] [&>svg]:opacity-0 peer-checked:[&>svg]:opacity-100"
        >
            <svg class="h-3.5 w-3.5 text-white transition-opacity" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
            </svg>
        </span>
    </span>
    <span class="text-sm text-[#0F291E] leading-snug">
        <span class="font-medium">{{ $label }}</span>
        @if($description)
            <span class="block text-xs text-[#335244] mt-0.5">{{ $description }}</span>
        @endif
    </span>
</label>
