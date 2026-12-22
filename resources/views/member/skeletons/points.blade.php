<div class="space-y-5" aria-hidden="true">
    {{-- Page Header --}}
    <div class="space-y-2">
        <div class="h-3 w-28 rounded skeleton-shimmer"></div>
        <div class="h-7 w-32 rounded-lg skeleton-shimmer"></div>
        <div class="h-4 w-72 max-w-full rounded skeleton-shimmer"></div>
    </div>

    {{-- Saldo Poin Hero Card --}}
    <div class="bg-forest-900 rounded-xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-2.5 min-w-0 flex-1">
                <div class="h-3.5 w-24 rounded bg-white/15"></div>
                <div class="h-9 w-36 rounded-lg bg-white/20"></div>
                <div class="h-4 w-48 max-w-full rounded bg-white/15"></div>
            </div>
            <div class="h-11 w-full sm:w-44 rounded-lg bg-white/20 shrink-0"></div>
        </div>
        <div class="pt-3.5 border-t border-white/10 space-y-2">
            <div class="h-3 w-56 max-w-full rounded bg-white/15"></div>
            <div class="h-1.5 w-full rounded-full bg-white/15"></div>
        </div>
    </div>

    {{-- Segmented Filter --}}
    <div class="bg-gray-200/70 p-1 rounded-xl grid grid-cols-3 gap-1">
        <div class="h-10 rounded-lg bg-white/90 skeleton-shimmer"></div>
        <div class="h-10 rounded-lg skeleton-shimmer opacity-60"></div>
        <div class="h-10 rounded-lg skeleton-shimmer opacity-60"></div>
    </div>

    {{-- Ledger Rows --}}
    <div class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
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
</div>
