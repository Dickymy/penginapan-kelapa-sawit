@extends('layouts.public')

@section('title', 'Kebijakan & Tata Tertib Penginapan — Penginapan Kelapa Sawit')
@section('meta_description', 'Tata tertib menginap, waktu check-in & check-out, ketentuan pembatalan reservasi, dan komitmen privasi tamu di Penginapan Kelapa Sawit, Kota Bangun II.')

@section('content')
<x-page-header
    variant="plain"
    eyebrow="Tata Tertib Menginap"
    title="Kebijakan Penginapan"
    subtitle="Panduan waktu menginap, ketentuan pembatalan reservasi, dan ketertiban bersama bagi seluruh tamu Penginapan Kelapa Sawit."
    :meta="$policy ? 'Versi ' . $policy->version . ' · Terakhir diperbarui ' . ($policy->published_at ? $policy->published_at->translatedFormat('d F Y') : 'Terbaru') : null"
    :breadcrumbs="[['label' => 'Kebijakan']]"
/>

{{-- Policy Content Container --}}
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-6 sm:space-y-8">
    @if($policy && count($sections) > 0)

        {{-- Welcome Note Card --}}
        <div class="bg-sand-50 rounded-2xl p-5 sm:p-6 border border-sand-200/90 flex items-start gap-3.5 sm:gap-4">
            <div class="w-9 h-9 rounded-lg bg-primary-700 text-white flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="text-sm sm:text-base text-gray-700 leading-relaxed text-pretty">
                <p class="font-semibold text-gray-900 text-base mb-1">Pengantar Tata Tertib</p>
                <p>Ketentuan di bawah ini disusun agar seluruh tamu dapat beristirahat dengan tenang, aman, dan nyaman selama menginap di Penginapan Kelapa Sawit.</p>
            </div>
        </div>

        {{-- Main Document Card --}}
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-gray-200/90 shadow-xs p-5 sm:p-8 lg:p-10 divide-y divide-gray-100">
            @foreach($sections as $index => $sec)
            <section id="{{ $sec['id'] }}" class="py-6 sm:py-8 first:pt-1 last:pb-1">
                {{-- Section Header --}}
                <div class="flex items-center justify-between gap-3 flex-wrap mb-4 sm:mb-5">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0
                            {{ $sec['color'] === 'amber' ? 'bg-amber-100 text-amber-700' : '' }}
                            {{ $sec['color'] === 'blue' ? 'bg-blue-100 text-blue-700' : '' }}
                            {{ $sec['color'] === 'emerald' ? 'bg-emerald-100 text-emerald-700' : '' }}
                            {{ $sec['color'] === 'indigo' ? 'bg-indigo-100 text-indigo-700' : '' }}
                            {{ $sec['color'] === 'primary' ? 'bg-primary-100 text-primary-700' : '' }}">

                            @if($sec['icon'] === 'calendar-cancel')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2zM10 15l4 4m0-4l-4 4"/></svg>
                            @elseif($sec['icon'] === 'shield')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            @elseif($sec['icon'] === 'credit-card')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            @elseif($sec['icon'] === 'clock')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @else
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            @endif
                        </div>
                        <h2 class="text-lg sm:text-xl font-bold text-gray-900 tracking-tight">
                            {{ $sec['title'] }}
                        </h2>
                    </div>

                    <span class="inline-flex text-xs font-semibold px-2.5 py-1 rounded-full border
                        {{ $sec['color'] === 'amber' ? 'bg-amber-50 text-amber-800 border-amber-200' : '' }}
                        {{ $sec['color'] === 'blue' ? 'bg-blue-50 text-blue-800 border-blue-200' : '' }}
                        {{ $sec['color'] === 'emerald' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : '' }}
                        {{ $sec['color'] === 'indigo' ? 'bg-indigo-50 text-indigo-800 border-indigo-200' : '' }}
                        {{ $sec['color'] === 'primary' ? 'bg-primary-50 text-primary-800 border-primary-200' : '' }}">
                        {{ $sec['badge'] }}
                    </span>
                </div>

                {{-- Section Body Items --}}
                <div class="space-y-3.5 pl-0 sm:pl-13">
                    @foreach($sec['items'] as $item)
                        @if($item['type'] === 'numbered')
                            <div class="flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold shrink-0 mt-0.5 bg-primary-50 text-primary-700 border border-primary-200">
                                    {{ $item['number'] }}
                                </span>
                                <div class="flex-1 text-sm sm:text-base text-gray-700 leading-relaxed text-pretty">
                                    {!! nl2br(e($item['text'])) !!}
                                </div>
                            </div>
                        @elseif($item['type'] === 'bullet')
                            <div class="flex items-start gap-3">
                                <span class="w-2 h-2 rounded-full bg-primary-500 shrink-0 mt-2.5" aria-hidden="true"></span>
                                <div class="flex-1 text-sm sm:text-base text-gray-700 leading-relaxed text-pretty">
                                    {!! nl2br(e($item['text'])) !!}
                                </div>
                            </div>
                        @else
                            <div class="text-sm sm:text-base text-gray-700 leading-relaxed text-pretty bg-gray-50/70 p-4 rounded-xl border border-gray-100">
                                {!! nl2br(e($item['text'])) !!}
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
            @endforeach
        </div>

        <p class="text-xs sm:text-sm text-gray-500 text-center sm:text-left">
            Dokumen ini berlaku untuk seluruh reservasi langsung maupun melalui staf Penginapan Kelapa Sawit.
        </p>

    @else
        {{-- Empty / Maintenance State --}}
        <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 text-center max-w-lg mx-auto shadow-xs">
            <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-4 text-gray-400">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <h2 class="text-lg sm:text-xl font-bold text-gray-900">Kebijakan Sedang Diperbarui</h2>
            <p class="text-sm text-gray-600 mt-2 leading-relaxed text-pretty">
                Manajemen sedang memperbarui dokumen kebijakan penginapan. Silakan hubungi staf kami jika membutuhkan informasi lebih lanjut sebelum melakukan pemesanan.
            </p>
            <div class="mt-6 flex justify-center">
                <a href="{{ route('home') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-xl text-sm font-semibold transition">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    @endif

    {{-- Help & Contact Box --}}
    <div class="bg-forest-900 rounded-2xl p-5 sm:p-8 text-white flex flex-col sm:flex-row items-center justify-between gap-5 reveal-calm">
        <div class="text-center sm:text-left">
            <h2 class="font-display text-lg sm:text-xl font-semibold">Ada Pertanyaan Mengenai Ketentuan Menginap?</h2>
            <p class="text-sm text-sand-200 mt-1 max-w-md leading-relaxed text-pretty">
                Resepsionis kami siap menjelaskan detail waktu check-in maupun aturan reservasi untuk rencana kedatangan Anda.
            </p>
        </div>
        <div class="w-full sm:w-auto shrink-0">
            @php
                $waPolicyUrl = \App\Support\WhatsApp::url(
                    $whatsapp,
                    'Halo Resepsionis Penginapan Kelapa Sawit, saya ingin menanyakan perihal ketentuan menginap.'
                );
            @endphp
            @if($waPolicyUrl)
            <a href="{{ $waPolicyUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 active:scale-[0.98] text-white font-bold text-sm shadow-md transition">
                <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                <span>Tanya Resepsionis via WhatsApp</span>
            </a>
            @else
            <a href="{{ route('contact.create') }}"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 rounded-xl bg-white hover:bg-gray-100 text-gray-900 font-bold text-sm shadow-md transition">
                <span>Hubungi Kami</span>
            </a>
            @endif
        </div>
    </div>
</div>
@endsection
