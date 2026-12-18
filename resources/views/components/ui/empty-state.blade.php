@props([
    'title',
    'description',
    'actionHref' => null,
    'actionLabel' => null,
])

<div class="surface-card p-8 text-center">
    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-[#E1EFE4] text-[#047857]">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
        </svg>
    </div>
    <h3 class="text-base font-bold text-[#0F291E]">{{ $title }}</h3>
    <p class="mt-1 text-sm text-[#335244] max-w-md mx-auto">{{ $description }}</p>
    @if($actionHref && $actionLabel)
        <div class="mt-5">
            <a href="{{ $actionHref }}" class="btn-base btn-primary">{{ $actionLabel }}</a>
        </div>
    @endif
</div>
