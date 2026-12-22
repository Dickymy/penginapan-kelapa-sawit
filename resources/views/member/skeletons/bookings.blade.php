<div class="space-y-4 sm:space-y-5" aria-hidden="true">
    {{-- Page Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="space-y-2 min-w-0 flex-1">
            <div class="h-3 w-28 rounded skeleton-shimmer"></div>
            <div class="h-7 w-40 rounded-lg skeleton-shimmer"></div>
        </div>
        <div class="h-11 w-24 sm:w-32 rounded-lg skeleton-shimmer shrink-0"></div>
    </div>

    {{-- 3-Column Segmented Filter --}}
    <div class="bg-gray-200/70 p-1 rounded-xl grid grid-cols-3 gap-1">
        <div class="h-10 rounded-lg bg-white/90 skeleton-shimmer"></div>
        <div class="h-10 rounded-lg skeleton-shimmer opacity-60"></div>
        <div class="h-10 rounded-lg skeleton-shimmer opacity-60"></div>
    </div>

    {{-- Booking Cards --}}
    <div class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
        <div class="px-4 py-3.5 sm:px-5 border-b border-gray-100">
            <div class="h-4 w-32 rounded skeleton-shimmer"></div>
        </div>
        <div class="divide-y divide-gray-100">
            @for($i = 0; $i < 3; $i++)
                <div class="px-4 py-4 sm:px-5 flex items-start gap-3.5">
                    <div class="w-14 h-14 rounded-xl skeleton-shimmer shrink-0"></div>
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="h-4 w-36 max-w-full rounded skeleton-shimmer"></div>
                            <div class="h-5 w-16 rounded-full skeleton-shimmer shrink-0"></div>
                        </div>
                        <div class="h-3.5 w-48 max-w-full rounded skeleton-shimmer"></div>
                        <div class="flex items-center justify-between gap-2 pt-0.5">
                            <div class="h-3 w-28 rounded skeleton-shimmer"></div>
                            <div class="h-4 w-20 rounded skeleton-shimmer"></div>
                        </div>
                    </div>
                </div>
            @endfor
        </div>
    </div>
</div>
