@props(['size' => 'md'])

@php
    $dim = match ($size) {
        'sm' => 'h-8 w-8',
        'lg' => 'h-12 w-12',
        default => 'h-10 w-10',
    };
@endphp

<svg
    {{ $attributes->merge(['class' => "{$dim} shrink-0"]) }}
    viewBox="0 0 64 64"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
>
    <rect width="64" height="64" rx="14" fill="#047857" />
    <rect x="3" y="3" width="58" height="58" rx="11" stroke="#A7F3D0" stroke-opacity="0.35" stroke-width="1.5" />
    {{-- Motif kitab terbuka & centang amanah --}}
    <path
        d="M16 21.5C16 19.567 17.567 18 19.5 18H30.5V45.5C27.5 43.8 23.5 43.5 19.5 43.5C17.567 43.5 16 41.933 16 40V21.5Z"
        fill="#FFFFFF"
        fill-opacity="0.95"
    />
    <path
        d="M48 21.5C48 19.567 46.433 18 44.5 18H33.5V45.5C36.5 43.8 40.5 43.5 44.5 43.5C46.433 43.5 48 41.933 48 40V21.5Z"
        fill="#D1FAE5"
    />
    <path
        d="M25.5 31.5L30.2 36.2L40.5 25.5"
        stroke="#064E3B"
        stroke-width="3.4"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
</svg>
