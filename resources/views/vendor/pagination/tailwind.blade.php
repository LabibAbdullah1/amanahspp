@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
        <p class="text-xs sm:text-sm text-[#335244]">
            Menampilkan
            <span class="font-mono-num font-semibold text-[#0F291E]">{{ $paginator->firstItem() }}</span>
            sampai
            <span class="font-mono-num font-semibold text-[#0F291E]">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-mono-num font-semibold text-[#0F291E]">{{ $paginator->total() }}</span>
            data
        </p>

        {{-- Navigasi Mobile --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="btn-base bg-[#F4FAF6] text-[#527062] border border-[#C7DEC9] cursor-not-allowed text-xs">
                    &larr; Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-base btn-secondary text-xs">
                    &larr; Sebelumnya
                </a>
            @endif

            <span class="font-mono-num text-xs font-semibold text-[#0F291E]">
                Hal {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-base btn-secondary text-xs">
                    Berikutnya &rarr;
                </a>
            @else
                <span class="btn-base bg-[#F4FAF6] text-[#527062] border border-[#C7DEC9] cursor-not-allowed text-xs">
                    Berikutnya &rarr;
                </span>
            @endif
        </div>

        {{-- Navigasi Desktop/Tablet --}}
        <div class="hidden sm:inline-flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Halaman sebelumnya" class="min-h-[40px] min-w-[40px] px-2.5 inline-flex items-center justify-center rounded-lg border border-[#C7DEC9] bg-[#F4FAF6] text-[#527062] cursor-not-allowed">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="min-h-[40px] min-w-[40px] px-2.5 inline-flex items-center justify-center rounded-lg border border-[#C7DEC9] bg-white text-[#0F291E] hover:bg-[#E1EFE4] transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="min-h-[40px] px-2 inline-flex items-center text-sm text-[#527062]">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="min-h-[40px] min-w-[40px] px-3 inline-flex items-center justify-center rounded-lg border border-[#047857] bg-[#047857] text-white font-mono-num text-sm font-bold">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}" class="min-h-[40px] min-w-[40px] px-3 inline-flex items-center justify-center rounded-lg border border-[#C7DEC9] bg-white text-[#0F291E] hover:bg-[#E1EFE4] font-mono-num text-sm font-medium transition-colors">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="min-h-[40px] min-w-[40px] px-2.5 inline-flex items-center justify-center rounded-lg border border-[#C7DEC9] bg-white text-[#0F291E] hover:bg-[#E1EFE4] transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="Halaman berikutnya" class="min-h-[40px] min-w-[40px] px-2.5 inline-flex items-center justify-center rounded-lg border border-[#C7DEC9] bg-[#F4FAF6] text-[#527062] cursor-not-allowed">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
