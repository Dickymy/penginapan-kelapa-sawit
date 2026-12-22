<div class="space-y-5" aria-hidden="true">
    {{-- Page Header --}}
    <div class="space-y-2">
        <div class="h-3 w-28 rounded skeleton-shimmer"></div>
        <div class="h-7 w-36 rounded-lg skeleton-shimmer"></div>
    </div>

    {{-- Identity Card --}}
    <div class="bg-white rounded-xl border border-gray-200/90 p-4 sm:p-5 flex items-center gap-3.5 sm:gap-4">
        <div class="w-14 h-14 rounded-full skeleton-shimmer shrink-0"></div>
        <div class="min-w-0 flex-1 space-y-2">
            <div class="h-5 w-40 max-w-full rounded skeleton-shimmer"></div>
            <div class="h-4 w-48 max-w-full rounded skeleton-shimmer"></div>
            <div class="h-3 w-32 rounded skeleton-shimmer"></div>
        </div>
    </div>

    {{-- Settings Menu Card --}}
    <div class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
        <div class="px-4 py-3.5 sm:px-5 border-b border-gray-100">
            <div class="h-4 w-32 rounded skeleton-shimmer"></div>
        </div>
        <div class="divide-y divide-gray-100">
            @for($i = 0; $i < 3; $i++)
                <div class="px-4 py-4 sm:px-5 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="h-4 w-36 max-w-full rounded skeleton-shimmer"></div>
                        <div class="h-3 w-52 max-w-full rounded skeleton-shimmer"></div>
                    </div>
                    <div class="w-4 h-4 rounded skeleton-shimmer shrink-0"></div>
                </div>
            @endfor
        </div>
    </div>

    {{-- Other Card --}}
    <div class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
        <div class="px-4 py-3.5 sm:px-5 border-b border-gray-100">
            <div class="h-4 w-20 rounded skeleton-shimmer"></div>
        </div>
        <div class="divide-y divide-gray-100">
            @for($i = 0; $i < 2; $i++)
                <div class="px-4 py-4 sm:px-5 flex items-center justify-between gap-3">
                    <div class="h-4 w-36 rounded skeleton-shimmer"></div>
                    <div class="w-4 h-4 rounded skeleton-shimmer shrink-0"></div>
                </div>
            @endfor
        </div>
    </div>
</div>
