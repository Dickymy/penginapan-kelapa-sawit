@props([
    'paginator',
    'itemLabel' => 'item',
])

@if($paginator->hasPages())
@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $from = $paginator->firstItem() ?? 0;
    $to = $paginator->lastItem() ?? 0;
    $total = $paginator->total();

    // Build compact page window (always includes 1, last, and current ± 1)
    $pages = [];
    if ($last <= 5) {
        $pages = range(1, $last);
    } else {
        $pages[] = 1;
        $start = max(2, $current - 1);
        $end = min($last - 1, $current + 1);

        if ($start > 2) {
            $pages[] = '...';
        }
        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }
        if ($end < $last - 1) {
            $pages[] = '...';
        }
        $pages[] = $last;
    }
@endphp

<nav aria-label="Navigasi halaman" class="pt-1">
    {{-- Mobile: clean thumb-friendly Previous / Page Indicator / Next --}}
    <div class="sm:hidden space-y-2">
        <div class="flex items-center justify-between gap-2">
            @if($paginator->onFirstPage())
                <span aria-disabled="true"
                      class="min-h-[42px] px-3.5 inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white/60 text-xs font-medium text-gray-300 select-none">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="min-h-[42px] px-3.5 inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 active:bg-gray-100 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Sebelumnya</span>
                </a>
            @endif

            <span class="text-xs font-medium text-gray-600 tabular-nums">
                {{ $current }} / {{ $last }}
            </span>

            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="min-h-[42px] px-3.5 inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 active:bg-gray-100 transition-colors">
                    <span>Berikutnya</span>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span aria-disabled="true"
                      class="min-h-[42px] px-3.5 inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white/60 text-xs font-medium text-gray-300 select-none">
                    <span>Berikutnya</span>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif
        </div>

        <p class="text-center text-xs text-gray-500 tabular-nums">
            Menampilkan {{ number_format($from) }}–{{ number_format($to) }} dari {{ number_format($total) }} {{ $itemLabel }}
        </p>
    </div>

    {{-- Desktop / Tablet: summary + compact numbered pagination --}}
    <div class="hidden sm:flex items-center justify-between gap-4">
        <p class="text-xs text-gray-500 tabular-nums">
            Menampilkan <span class="font-medium text-gray-700">{{ number_format($from) }}–{{ number_format($to) }}</span> dari <span class="font-medium text-gray-700">{{ number_format($total) }}</span> {{ $itemLabel }}
        </p>

        <div class="inline-flex items-center gap-1">
            @if($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Halaman sebelumnya"
                      class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-gray-200/80 bg-white/60 text-gray-300 select-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"
                   class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </a>
            @endif

            @foreach($pages as $page)
                @if($page === '...')
                    <span class="h-9 px-1.5 inline-flex items-center justify-center text-xs text-gray-400 select-none">&hellip;</span>
                @elseif($page === $current)
                    <span aria-current="page"
                          class="h-9 min-w-[36px] px-2.5 inline-flex items-center justify-center rounded-lg bg-primary-600 text-white text-xs font-semibold tabular-nums">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $paginator->url($page) }}"
                       class="h-9 min-w-[36px] px-2.5 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 text-xs font-medium tabular-nums transition-colors">
                        {{ $page }}
                    </a>
                @endif
            @endforeach

            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"
                   class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="Halaman berikutnya"
                      class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-gray-200/80 bg-white/60 text-gray-300 select-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif
        </div>
    </div>
</nav>
@endif
