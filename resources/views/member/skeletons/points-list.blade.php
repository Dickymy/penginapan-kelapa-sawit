<div class="bg-white rounded-xl border border-gray-200/90 overflow-hidden" aria-hidden="true">
    <div class="px-4 py-3.5 sm:px-5 border-b border-gray-100">
        <div class="h-4 w-40 rounded skeleton-shimmer"></div>
    </div>
    <div class="divide-y divide-gray-100">
        @for($i = 0; $i < 5; $i++)
            <div class="px-4 py-3.5 sm:px-5 flex items-center justify-between gap-3">
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="h-4 w-48 max-w-full rounded skeleton-shimmer"></div>
                    <div class="h-3 w-32 max-w-full rounded skeleton-shimmer"></div>
                </div>
                <div class="space-y-1.5 text-right shrink-0">
                    <div class="h-4 w-14 rounded skeleton-shimmer ml-auto"></div>
                    <div class="h-3 w-16 rounded skeleton-shimmer ml-auto"></div>
                </div>
            </div>
        @endfor
    </div>
</div>
