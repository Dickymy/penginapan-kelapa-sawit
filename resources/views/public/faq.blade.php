@extends('layouts.public')

@section('title', 'FAQ — Pertanyaan yang Sering Diajukan — Penginapan Kelapa Sawit')
@section('meta_description', 'Temukan jawaban atas pertanyaan yang sering diajukan mengenai pemesanan, fasilitas, pembayaran, dan kebijakan di Penginapan Kelapa Sawit, Kota Bangun II.')

@section('content')
@php
    $categoryLabel = function (?string $cat): string {
        return match (strtolower(trim((string) $cat))) {
            'general', 'umum' => 'Informasi Umum',
            'booking', 'reservasi', 'pemesanan' => 'Pemesanan',
            'payment', 'pembayaran' => 'Pembayaran',
            'facility', 'facilities', 'fasilitas' => 'Fasilitas',
            'policy', 'kebijakan' => 'Kebijakan',
            'loyalty', 'poin' => 'Poin Loyalitas',
            default => $cat ? ucfirst($cat) : 'Informasi Umum',
        };
    };
    $waUrl = \App\Support\WhatsApp::url(
        \App\Models\Setting::get('contact', 'whatsapp', ''),
        'Halo Resepsionis Penginapan Kelapa Sawit, saya memiliki pertanyaan mengenai penginapan.'
    );
@endphp

<x-page-header
    variant="plain"
    eyebrow="Pusat Informasi"
    title="Pertanyaan yang Sering Diajukan"
    subtitle="Penjelasan singkat seputar pemesanan kamar, waktu check-in dan check-out, fasilitas, hingga metode pembayaran."
    :breadcrumbs="[['label' => 'FAQ']]"
/>

{{-- FAQ Interactive Container --}}
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8"
     x-data="{ activeCategory: 'all' }">

    @if($faqs->isEmpty())
        <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 text-center max-w-lg mx-auto shadow-xs">
            <div class="w-16 h-16 mx-auto bg-gray-100 rounded-2xl flex items-center justify-center mb-4 text-gray-400">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h2 class="text-lg sm:text-xl font-bold text-gray-900">Belum Ada FAQ</h2>
            <p class="text-sm text-gray-600 mt-2 leading-relaxed text-pretty">
                Informasi tanya-jawab sedang disiapkan. Jika Anda membutuhkan informasi segera, silakan hubungi resepsionis kami.
            </p>
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                @if($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 bg-emerald-600 text-white rounded-xl text-sm font-semibold hover:bg-emerald-700 transition">
                        Chat Resepsionis via WhatsApp
                    </a>
                @endif
                <a href="{{ route('contact.create') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 bg-gray-100 text-gray-800 rounded-xl text-sm font-semibold hover:bg-gray-200 transition">
                    Hubungi Kami
                </a>
            </div>
        </div>
    @else
        {{-- Category Filter Pills --}}
        @if($faqs->count() > 1)
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar -mx-4 px-4 pb-1 sm:mx-0 sm:px-0 sm:pb-0 sm:flex-wrap"
             role="group" aria-label="Filter topik FAQ">
            <button type="button"
                    @click="activeCategory = 'all'"
                    :aria-pressed="(activeCategory === 'all').toString()"
                    :class="activeCategory === 'all' ? 'bg-primary-600 text-white border-primary-600 shadow-xs' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                    class="min-h-[44px] px-4 py-2.5 rounded-full text-sm font-semibold border whitespace-nowrap shrink-0 transition cursor-pointer">
                Semua Topik
            </button>
            @foreach($faqs->keys() as $category)
            <button type="button"
                    @click="activeCategory = @js($category)"
                    :aria-pressed="(activeCategory === @js($category)).toString()"
                    :class="activeCategory === @js($category) ? 'bg-primary-600 text-white border-primary-600 shadow-xs' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                    class="min-h-[44px] px-4 py-2.5 rounded-full text-sm font-semibold border whitespace-nowrap shrink-0 transition cursor-pointer">
                {{ $categoryLabel($category) }}
            </button>
            @endforeach
        </div>
        @endif

        {{-- Questions List Grouped by Category (Native <details> accordion) --}}
        <div class="space-y-8">
            @foreach($faqs as $category => $items)
            @php $headingId = 'faq-cat-' . $loop->index; @endphp
            <section class="faq-accordion"
                     aria-labelledby="{{ $headingId }}"
                     x-show="activeCategory === 'all' || activeCategory === @js($category)"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <span class="w-2.5 h-2.5 rounded-full bg-primary-600 shrink-0" aria-hidden="true"></span>
                    <h2 id="{{ $headingId }}" class="text-lg sm:text-xl font-bold text-gray-900">
                        {{ $categoryLabel($category) }}
                    </h2>
                </div>

                <div class="space-y-3">
                    @foreach($items as $faq)
                    <details class="group bg-white border border-gray-200/90 open:border-primary-300 open:shadow-sm open:ring-2 open:ring-primary-500/10 hover:border-gray-300 rounded-2xl shadow-xs transition-all duration-200 overflow-hidden">
                        <summary class="w-full min-h-[52px] px-4 sm:px-5 py-4 text-left flex items-center gap-3.5 cursor-pointer select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 group-open:bg-primary-50/40 hover:bg-gray-50/80 transition-colors duration-200">
                            <span class="w-7 h-7 rounded-lg bg-gray-100 text-gray-600 group-open:bg-primary-600 group-open:text-white flex items-center justify-center shrink-0 transition-colors duration-200" aria-hidden="true">
                                <svg class="w-4 h-4 transform transition-transform duration-200 -rotate-90 group-open:rotate-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </span>
                            <span class="font-semibold text-sm sm:text-base leading-snug text-gray-900 group-open:text-primary-900 flex-1 min-w-0">
                                {{ $faq->question }}
                            </span>
                        </summary>

                        <div class="px-4 sm:px-5 pb-5 pt-3 text-sm sm:text-base text-gray-700 leading-relaxed text-pretty border-t border-gray-100 bg-gray-50/40">
                            {!! nl2br(e($faq->answer)) !!}
                        </div>
                    </details>
                    @endforeach
                </div>
            </section>
            @endforeach
        </div>

        {{-- Still have questions CTA Box --}}
        <div class="bg-forest-900 rounded-2xl p-5 sm:p-8 text-white flex flex-col sm:flex-row items-center justify-between gap-5 reveal-calm">
            <div class="text-center sm:text-left">
                <h2 class="font-display text-lg sm:text-xl font-semibold">Belum Menemukan Jawaban yang Dicari?</h2>
                <p class="text-sm text-sand-200 mt-1 max-w-md leading-relaxed text-pretty">
                    Hubungi resepsionis kami untuk menanyakan ketersediaan kamar atau kebutuhan khusus rencana menginap Anda.
                </p>
            </div>
            <div class="w-full sm:w-auto shrink-0">
                @if($waUrl)
                <a href="{{ $waUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 active:scale-[0.98] text-white font-bold text-sm shadow-md transition">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                    <span>Hubungi Resepsionis via WhatsApp</span>
                </a>
                @else
                <a href="{{ route('contact.create') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 rounded-xl bg-white hover:bg-gray-100 text-gray-900 font-bold text-sm shadow-md transition">
                    <span>Kirim Pesan ke Kami</span>
                </a>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
