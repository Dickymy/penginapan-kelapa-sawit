<div class="bg-white rounded-xl border border-gray-200/90 overflow-hidden" aria-hidden="true">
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
