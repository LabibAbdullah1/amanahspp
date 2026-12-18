@props(['type' => 'error', 'title' => null])

@php
    $styles = match ($type) {
        'success' => 'border-green-700 bg-green-50 text-green-900',
        'warning' => 'border-amber-700 bg-amber-50 text-amber-950',
        default => 'border-red-700 bg-red-50 text-red-900',
    };
@endphp

<div role="alert" {{ $attributes->merge(['class' => "rounded-xl border-l-4 p-4 {$styles}"]) }}>
    @if($title)
        <p class="text-sm font-bold">{{ $title }}</p>
    @endif
    <div class="text-sm {{ $title ? 'mt-1' : '' }}">
        {{ $slot }}
    </div>
</div>
