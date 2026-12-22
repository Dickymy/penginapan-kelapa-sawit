@props([
    'title' => null,
    'subtitle' => null,
    'actionLabel' => null,
    'actionHref' => null,
    'tone' => 'default', // default | warning
])

@php
    $borderClass = $tone === 'warning' ? 'border-amber-300/90' : 'border-gray-200/90';
    $headerBgClass = $tone === 'warning' ? 'bg-amber-50/70 border-amber-200/70' : 'bg-white border-gray-100';
    $titleClass = $tone === 'warning' ? 'text-amber-950' : 'text-gray-900';
    $subtitleClass = $tone === 'warning' ? 'text-amber-800/90' : 'text-gray-500';
@endphp

<section {{ $attributes->merge(['class' => "bg-white rounded-xl border {$borderClass} overflow-hidden"]) }}>
    @if($title || $actionLabel)
        <div class="px-4 py-3 sm:px-5 border-b {{ $headerBgClass }} flex items-center justify-between gap-3">
            <div class="min-w-0">
                @if($title)
                    <h2 class="text-sm font-semibold {{ $titleClass }}">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="text-xs {{ $subtitleClass }} mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @if($actionLabel && $actionHref)
                <a href="{{ $actionHref }}"
                   class="shrink-0 text-xs font-semibold text-primary-700 hover:text-primary-800 py-1.5 px-2 -mr-2 rounded-md transition-colors">
                    {{ $actionLabel }}
                </a>
            @endif
        </div>
    @endif

    <div class="divide-y divide-gray-100">
        {{ $slot }}
    </div>
</section>
