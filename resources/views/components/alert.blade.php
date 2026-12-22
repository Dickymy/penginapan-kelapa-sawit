@props([
    'type' => 'info',
    'title' => '',
    'message' => '',
    'dismissible' => true,
])

@php
$config = match ($type) {
    'success' => [
        'surface' => 'bg-emerald-50/70 border-emerald-200/80 border-l-emerald-600',
        'title' => 'text-emerald-950',
        'text' => 'text-emerald-900',
        'iconColor' => 'text-emerald-600',
        'close' => 'text-emerald-700/70 hover:text-emerald-900 hover:bg-emerald-100/80',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>',
    ],
    'error' => [
        'surface' => 'bg-rose-50/75 border-rose-200/85 border-l-rose-600',
        'title' => 'text-rose-950',
        'text' => 'text-rose-900',
        'iconColor' => 'text-rose-600',
        'close' => 'text-rose-700/70 hover:text-rose-900 hover:bg-rose-100/80',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    ],
    'warning' => [
        'surface' => 'bg-amber-50/80 border-amber-200/90 border-l-amber-500',
        'title' => 'text-amber-950',
        'text' => 'text-amber-900',
        'iconColor' => 'text-amber-600',
        'close' => 'text-amber-800/70 hover:text-amber-950 hover:bg-amber-100/80',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>',
    ],
    default => [
        'surface' => 'bg-sand-50 border-sand-200 border-l-forest-800',
        'title' => 'text-gray-900',
        'text' => 'text-gray-700',
        'iconColor' => 'text-forest-800',
        'close' => 'text-gray-500 hover:text-gray-800 hover:bg-sand-200/60',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    ],
};
@endphp

<div x-data="{ show: true }"
     x-show="show"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 -translate-y-1"
     {{ $attributes->merge(['class' => 'rounded-xl border border-l-[3.5px] px-4 py-3.5 mb-4 shadow-[0_2px_10px_-4px_rgba(15,23,42,0.06)] ' . $config['surface']]) }}
     role="alert">
    <div class="flex items-start gap-3">
        <svg class="w-[18px] h-[18px] shrink-0 mt-0.5 {{ $config['iconColor'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            {!! $config['icon'] !!}
        </svg>

        <div class="flex-1 min-w-0 text-sm leading-relaxed {{ $config['text'] }}">
            @if($title)
                <p class="font-semibold {{ $config['title'] }} {{ ($message || !$slot->isEmpty()) ? 'mb-0.5' : '' }}">{{ $title }}</p>
            @endif

            @if($message)
                <p class="break-words">{{ $message }}</p>
            @endif

            @if(!$slot->isEmpty())
                <div>{{ $slot }}</div>
            @endif
        </div>

        @if($dismissible)
            <button @click="show = false"
                    type="button"
                    class="shrink-0 -mr-1.5 -my-1.5 min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg transition cursor-pointer {{ $config['close'] }}"
                    aria-label="Tutup pemberitahuan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        @endif
    </div>
</div>
