@extends('layouts.public')

@section('title', 'Aturan Menginap — Penginapan Kelapa Sawit')
@section('meta_description', 'Jam check-in dan check-out, tata tertib kamar, serta ketentuan pembatalan di Penginapan Kelapa Sawit, Kota Bangun II.')

@section('content')
@php
    $checkInDisplay = $checkInTime
        ? 'Mulai ' . \App\Support\StayTimes::formatDot($checkInTime) . ' WITA'
        : 'Fleksibel';
    $checkOutDisplay = 'Maks. ' . \App\Support\StayTimes::formatDot($checkOutTime) . ' WITA';
    $waPolicyUrl = \App\Support\WhatsApp::url(
        $whatsapp,
        'Halo Penginapan Kelapa Sawit, saya mau tanya soal aturan menginap.'
    );
    $updatedLabel = null;
    if ($policy) {
        $date = $policy->published_at ?? $policy->updated_at;
        if ($date) {
            $updatedLabel = 'Terakhir diperbarui ' . $date->translatedFormat('d F Y');
        }
    }
@endphp

<x-page-header
    variant="plain"
    eyebrow="Penginapan Kelapa Sawit"
    title="Aturan Menginap"
    subtitle="Jam check-in dan check-out, tata tertib kamar, serta ketentuan pembatalan."
    :meta="$updatedLabel"
    :breadcrumbs="[['label' => 'Aturan Menginap']]"
/>

{{-- Isi Aturan & Ringkasan (Tata Letak 7/5 Selaras Halaman Tentang Kami) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        {{-- Kolom Kiri: Daftar Aturan Langsung --}}
        <div class="order-2 lg:order-1 lg:col-span-7">
            @if($policy && count($sections) > 0)
                <div class="space-y-8 sm:space-y-10">
                    @foreach($sections as $index => $sec)
                        @php
                            $groups = [];
                            foreach ($sec['items'] as $item) {
                                $type = $item['type'];
                                $lastIndex = count($groups) - 1;
                                if ($lastIndex >= 0 && $groups[$lastIndex]['type'] === $type && $type !== 'paragraph') {
                                    $groups[$lastIndex]['items'][] = $item;
                                } else {
                                    $groups[] = [
                                        'type' => $type,
                                        'items' => [$item],
                                    ];
                                }
                            }
                        @endphp

                        <article id="{{ $sec['id'] }}" class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: {{ $index }};">
                            <h2 class="font-display text-xl sm:text-2xl font-semibold text-gray-900 mb-3">
                                {{ $sec['title'] }}
                            </h2>

                            <div class="space-y-3 text-sm sm:text-base text-gray-700 leading-relaxed text-pretty">
                                @foreach($groups as $group)
                                    @if($group['type'] === 'bullet')
                                        <ul class="list-disc pl-5 space-y-2 marker:text-gray-400">
                                            @foreach($group['items'] as $item)
                                                <li>{!! nl2br(e($item['text'])) !!}</li>
                                            @endforeach
                                        </ul>
                                    @elseif($group['type'] === 'numbered')
                                        <ol class="list-decimal pl-5 space-y-2 marker:text-gray-500">
                                            @foreach($group['items'] as $item)
                                                <li>{!! nl2br(e($item['text'])) !!}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        @foreach($group['items'] as $item)
                                            <p>{!! nl2br(e($item['text'])) !!}</p>
                                        @endforeach
                                    @endif
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="pt-5 border-t-2 border-primary-700 text-sm sm:text-base text-gray-700 leading-relaxed">
                    <h2 class="font-display text-xl sm:text-2xl font-semibold text-gray-900 mb-2">Aturan Sedang Diperbarui</h2>
                    <p>Catatan aturan menginap sedang diperbarui. Silakan hubungi kami langsung kalau ada yang ingin ditanyakan sebelum memesan.</p>
                </div>
            @endif
        </div>

        {{-- Kolom Kanan: Kartu Ringkasan (Gaya Identik dengan Tentang Kami) --}}
        <aside class="order-1 lg:order-2 lg:col-span-5 lg:sticky lg:top-24 bg-sand-50 border border-sand-200/90 rounded-2xl p-5 sm:p-7 reveal-card" style="--card-index: 1;">
            <h2 class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700 mb-4">Ringkasan</h2>
            <dl class="divide-y divide-sand-200">
                <div class="py-3.5 first:pt-0 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Check-in</dt>
                    <dd class="font-display text-lg sm:text-xl font-semibold text-gray-900 text-right">{{ $checkInDisplay }}</dd>
                </div>
                <div class="py-3.5 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Check-out</dt>
                    <dd class="font-display text-lg sm:text-xl font-semibold text-gray-900 text-right">{{ $checkOutDisplay }}</dd>
                </div>
                <div class="py-3.5 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Identitas Check-in</dt>
                    <dd class="font-display text-lg sm:text-xl font-semibold text-gray-900 text-right">Tidak Perlu</dd>
                </div>
                <div class="py-3.5 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Area Merokok</dt>
                    <dd class="text-sm font-semibold text-gray-900 text-right">Teras / Luar Kamar</dd>
                </div>
                <div class="py-3.5 last:pb-0 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Batal / Ganti Tanggal</dt>
                    <dd class="text-sm font-semibold text-gray-900 text-right">Maks. H-1 via WhatsApp</dd>
                </div>
            </dl>
        </aside>
    </div>
</section>

{{-- CTA Section (Seragam dengan Halaman Tentang Kami) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 sm:pb-16 reveal-calm">
    <div class="bg-forest-900 rounded-2xl p-6 sm:p-10 lg:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="max-w-xl">
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-white">
                Perlu Info Lebih Lanjut?
            </h2>
            <p class="mt-2 text-sm sm:text-base text-sand-200 leading-relaxed text-pretty">
                Hubungi kami lewat WhatsApp untuk konfirmasi jam kedatangan, ganti tanggal, atau cek kamar yang tersedia.
            </p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 shrink-0">
            @if($waPolicyUrl)
                <a href="{{ $waPolicyUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 bg-primary-600 text-white rounded-xl font-semibold text-sm sm:text-base hover:bg-primary-500 active:scale-[0.98] transition">
                    Chat WhatsApp
                </a>
            @else
                <a href="{{ route('contact.create') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 bg-primary-600 text-white rounded-xl font-semibold text-sm sm:text-base hover:bg-primary-500 active:scale-[0.98] transition">
                    Hubungi Kami
                </a>
            @endif
            <a href="{{ route('rooms.index') }}"
               class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 border border-white/30 text-white rounded-xl font-semibold text-sm sm:text-base hover:bg-white/10 active:scale-[0.98] transition">
                Lihat Pilihan Kamar
            </a>
        </div>
    </div>
</section>
@endsection
