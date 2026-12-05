@props([
    'title',
    'subtitle' => null,
    'eyebrow' => null,
    'breadcrumbs' => [],
    'variant' => 'plain', // plain (solid) | image (khusus halaman Kamar) | member
    'image' => null,
    'imageAlt' => '',
    'imagePosition' => null,
    'meta' => null,
])

@php
    $resolvedSrc = null;
    $resolvedSrcset = null;
    $resolvedAlt = $imageAlt ?: $title;
    $resolvedPosition = $imagePosition ?: '50% 50%';

    if ($variant === 'image') {
        if (is_array($image)) {
            $resolvedSrc = $image['src'] ?? null;
            $resolvedSrcset = $image['srcset'] ?? null;
            $resolvedAlt = $imageAlt ?: ($image['alt'] ?? $title);
            $resolvedPosition = $imagePosition ?: ($image['object_position'] ?? '50% 50%');
        } elseif (is_string($image) && $image !== '') {
            $resolvedSrc = $image;
        }
        $effectiveVariant = $resolvedSrc ? 'image' : 'plain';
    } else {
        $effectiveVariant = $variant;
    }

    $trail = [];
    if (!empty($breadcrumbs)) {
        $first = $breadcrumbs[0] ?? null;
        if ($effectiveVariant !== 'member' && ($first['label'] ?? '') !== 'Beranda') {
            $trail[] = ['label' => 'Beranda', 'url' => route('home')];
        }
        foreach ($breadcrumbs as $crumb) {
            $trail[] = [
                'label' => $crumb['label'],
                'url' => $crumb['url'] ?? url()->current(),
            ];
        }
    }

    $titleWords = preg_split('/\s+/u', trim((string) $title), -1, PREG_SPLIT_NO_EMPTY) ?: [$title];
@endphp

@if($effectiveVariant === 'member')
    <header class="bg-white rounded-2xl border border-gray-200/80 shadow-[0_2px_12px_rgb(0,0,0,0.03)] px-5 py-5 sm:px-7 sm:py-6 relative overflow-hidden member-stagger">
        <div class="absolute inset-y-0 left-0 w-1 bg-primary-700" aria-hidden="true"></div>

        @if(!empty($trail))
            <nav aria-label="Breadcrumb" class="mb-2.5" style="--stagger: 0;">
                <ol class="breadcrumb-list flex flex-wrap items-center text-xs text-gray-500">
                    @foreach($trail as $item)
                        <li class="inline-flex items-center">
                            @if($loop->last)
                                <a href="{{ $item['url'] }}" aria-current="page" class="font-semibold text-gray-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 rounded-xs">
                                    {{ $item['label'] }}
                                </a>
                            @else
                                <a href="{{ $item['url'] }}" class="text-gray-500 hover:text-primary-700 hover:underline underline-offset-4 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 rounded-xs">
                                    {{ $item['label'] }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4" style="--stagger: 1;">
            <div class="min-w-0">
                @if($eyebrow)
                    <div class="flex items-center gap-2.5 mb-1.5">
                        <span class="w-5 h-[1.5px] bg-earth-600 shrink-0 eyebrow-rule" aria-hidden="true"></span>
                        <span class="text-xs font-semibold uppercase tracking-[0.12em] text-earth-700">{{ $eyebrow }}</span>
                    </div>
                @endif

                <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 tracking-[-0.015em] leading-tight text-balance">
                    {{ $title }}
                </h1>

                @if($subtitle)
                    <p class="mt-1.5 text-sm sm:text-base text-gray-600 max-w-2xl leading-relaxed text-pretty">
                        {{ $subtitle }}
                    </p>
                @endif

                @if($meta)
                    <p class="mt-2 text-xs text-gray-500">{{ $meta }}</p>
                @endif
            </div>

            @if(isset($actions) && trim((string) $actions) !== '')
                <div class="shrink-0 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    {{ $actions }}
                </div>
            @endif
        </div>
    </header>
@elseif($effectiveVariant === 'image')
    {{-- Khusus Halaman Kamar (/kamar): Banner Foto Asli dengan Parallax Halus --}}
    <section class="header-stage relative bg-forest-950 text-white py-12 sm:py-16 lg:py-20 overflow-hidden border-b border-forest-900">
        <div class="absolute -inset-y-6 inset-x-0 pointer-events-none select-none header-depth-bg">
            <img src="{{ $resolvedSrc }}"
                 @if($resolvedSrcset) srcset="{{ $resolvedSrcset }}" sizes="100vw" @endif
                 alt="{{ $resolvedAlt }}"
                 width="1600"
                 height="640"
                 fetchpriority="high"
                 decoding="async"
                 style="object-position: {{ $resolvedPosition }};"
                 class="w-full h-full object-cover hero-photo-settle">
            <div class="absolute inset-0 bg-gradient-to-t from-forest-950/92 via-forest-950/70 to-forest-950/46 sm:bg-gradient-to-r sm:from-forest-950/92 sm:via-forest-950/70 sm:to-forest-950/34"></div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 header-scroll-copy">
            <div class="hero-stagger">
                @if(!empty($trail))
                    <nav aria-label="Breadcrumb" class="mb-4" style="--stagger: 0;">
                        <ol class="breadcrumb-list flex flex-wrap items-center text-xs text-sand-200/90">
                            @foreach($trail as $item)
                                <li class="inline-flex items-center">
                                    @if($loop->last)
                                        <a href="{{ $item['url'] }}" aria-current="page" class="font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white rounded-xs">
                                            {{ $item['label'] }}
                                        </a>
                                    @else
                                        <a href="{{ $item['url'] }}" class="text-sand-200/85 hover:text-white hover:underline underline-offset-4 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white rounded-xs">
                                            {{ $item['label'] }}
                                        </a>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                @endif

                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6" style="--stagger: 1;">
                    <div class="max-w-2xl">
                        @if($eyebrow)
                            <div class="flex items-center gap-2.5 mb-2.5">
                                <span class="w-6 h-[1.5px] bg-earth-400 shrink-0 eyebrow-rule" aria-hidden="true"></span>
                                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-300">{{ $eyebrow }}</span>
                            </div>
                        @endif

                        <h1 class="font-display text-3xl sm:text-4xl lg:text-[2.75rem] font-semibold tracking-[-0.015em] leading-[1.15] text-white text-balance">
                            <span class="sr-only">{{ $title }}</span>
                            <span aria-hidden="true">
                                @foreach($titleWords as $wIndex => $word)
                                    <span class="title-word-mask"><span class="title-word" style="--word-index: {{ $wIndex }};">{{ $word }}</span></span>{{ !$loop->last ? ' ' : '' }}
                                @endforeach
                            </span>
                        </h1>

                        @if($subtitle)
                            <p class="mt-3 text-sm sm:text-base text-sand-100/90 leading-relaxed text-pretty max-w-xl">
                                {{ $subtitle }}
                            </p>
                        @endif

                        @if($meta)
                            <p class="mt-3.5 pt-3 border-t border-white/15 inline-block text-xs text-sand-200/90">
                                {{ $meta }}
                            </p>
                        @endif
                    </div>

                    @if(isset($actions) && trim((string) $actions) !== '')
                        <div class="shrink-0 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            {{ $actions }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@else
    {{-- Latar Solid Hangat & Bersih (Tanpa Foto, Tanpa Ornamen Ramai) untuk Seluruh Halaman Lain --}}
    <section class="header-stage relative bg-sand-100 border-b border-sand-200 py-10 sm:py-13 lg:py-15 overflow-hidden">
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 header-scroll-copy">
            <div class="hero-stagger">
                @if(!empty($trail))
                    <nav aria-label="Breadcrumb" class="mb-3.5" style="--stagger: 0;">
                        <ol class="breadcrumb-list flex flex-wrap items-center text-xs text-gray-600">
                            @foreach($trail as $item)
                                <li class="inline-flex items-center">
                                    @if($loop->last)
                                        <a href="{{ $item['url'] }}" aria-current="page" class="font-semibold text-gray-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 rounded-xs">
                                            {{ $item['label'] }}
                                        </a>
                                    @else
                                        <a href="{{ $item['url'] }}" class="text-gray-600 hover:text-primary-800 hover:underline underline-offset-4 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 rounded-xs">
                                            {{ $item['label'] }}
                                        </a>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                @endif

                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6" style="--stagger: 1;">
                    <div class="max-w-2xl">
                        @if($eyebrow)
                            <div class="flex items-center gap-2.5 mb-2">
                                <span class="w-6 h-[1.5px] bg-earth-600 shrink-0 eyebrow-rule" aria-hidden="true"></span>
                                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">{{ $eyebrow }}</span>
                            </div>
                        @endif

                        <h1 class="font-display text-3xl sm:text-4xl lg:text-[2.65rem] font-semibold tracking-[-0.015em] leading-[1.15] text-gray-900 text-balance">
                            <span class="sr-only">{{ $title }}</span>
                            <span aria-hidden="true">
                                @foreach($titleWords as $wIndex => $word)
                                    <span class="title-word-mask"><span class="title-word" style="--word-index: {{ $wIndex }};">{{ $word }}</span></span>{{ !$loop->last ? ' ' : '' }}
                                @endforeach
                            </span>
                        </h1>

                        @if($subtitle)
                            <p class="mt-3 text-sm sm:text-base text-gray-700 leading-relaxed text-pretty max-w-xl">
                                {{ $subtitle }}
                            </p>
                        @endif

                        @if($meta)
                            <p class="mt-3.5 pt-3 border-t border-sand-300/70 inline-block text-xs text-gray-600">
                                {{ $meta }}
                            </p>
                        @endif
                    </div>

                    @if(isset($actions) && trim((string) $actions) !== '')
                        <div class="shrink-0 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            {{ $actions }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endif
