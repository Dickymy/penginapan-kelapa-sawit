<div class="space-y-5 sm:space-y-6" aria-hidden="true">
    {{-- Page Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="space-y-2 min-w-0 flex-1">
            <div class="h-7 w-40 sm:w-52 rounded-lg skeleton-shimmer"></div>
            <div class="h-4 w-56 sm:w-72 max-w-full rounded-md skeleton-shimmer"></div>
        </div>
        <div class="h-11 w-28 sm:w-32 rounded-lg skeleton-shimmer shrink-0"></div>
    </div>

    {{-- Spotlight "Langkah Berikutnya" Card --}}
    <div class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
        <div class="px-4 py-2.5 sm:px-5 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between gap-2">
            <div class="h-3.5 w-44 rounded skeleton-shimmer"></div>
            <div class="h-3.5 w-24 rounded skeleton-shimmer"></div>
        </div>
        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0 flex-1">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl skeleton-shimmer shrink-0"></div>
                <div class="min-w-0 flex-1 space-y-2 pt-0.5">
                    <div class="h-5 w-48 max-w-full rounded skeleton-shimmer"></div>
                    <div class="h-4 w-36 max-w-full rounded skeleton-shimmer"></div>
                    <div class="h-3.5 w-44 max-w-full rounded skeleton-shimmer"></div>
                </div>
            </div>
            <div class="h-11 w-full sm:w-32 rounded-lg skeleton-shimmer shrink-0"></div>
        </div>
    </div>

    {{-- 3-Column Summary Strip --}}
    <div class="bg-white rounded-xl border border-gray-200/90 grid grid-cols-3 divide-x divide-gray-100 overflow-hidden">
        @for($i = 0; $i < 3; $i++)
            <div class="p-3.5 sm:p-4 space-y-2">
                <div class="h-3 w-16 max-w-full rounded skeleton-shimmer"></div>
                <div class="h-6 w-12 rounded skeleton-shimmer"></div>
                <div class="h-3 w-14 max-w-full rounded skeleton-shimmer"></div>
            </div>
        @endfor
    </div>

    {{-- Secondary Section List --}}
    <div class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
        <div class="px-4 py-3.5 sm:px-5 border-b border-gray-100 flex items-center justify-between">
            <div class="h-4 w-36 rounded skeleton-shimmer"></div>
            <div class="h-3.5 w-16 rounded skeleton-shimmer"></div>
        </div>
        <div class="divide-y divide-gray-100">
            @for($i = 0; $i < 2; $i++)
                <div class="px-4 py-3.5 sm:px-5 flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-lg skeleton-shimmer shrink-0"></div>
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="h-4 w-44 max-w-full rounded skeleton-shimmer"></div>
                        <div class="h-3.5 w-32 max-w-full rounded skeleton-shimmer"></div>
                    </div>
                    <div class="h-4 w-20 rounded skeleton-shimmer shrink-0 hidden sm:block"></div>
                </div>
            @endfor
        </div>
    </div>
</div>
