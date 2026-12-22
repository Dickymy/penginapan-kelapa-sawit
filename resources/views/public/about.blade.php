@extends('layouts.public')

@section('title', 'Tentang Kami — ' . $propertyName)
@section('meta_description', 'Profil ' . $propertyName . ' di Gunung Kelambu, SP 2, Kota Bangun II — penginapan satu lantai yang bersih, tenang, dan dekat toko sembako.')

@section('content')
<x-page-header
    variant="plain"
    eyebrow="Profil Properti"
    :title="'Tentang ' . $propertyName"
    subtitle="Penginapan satu lantai di Gunung Kelambu, SP 2, Kota Bangun II — tempat istirahat yang tenang untuk tamu dinas, pekerja lapangan, maupun keluarga."
    :breadcrumbs="[['label' => 'Tentang Kami']]"
/>

{{-- Cerita & Fakta Properti --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        <div class="lg:col-span-7 space-y-4 text-sm sm:text-base text-gray-700 leading-relaxed text-pretty reveal-heading">
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-3">
                Tempat Istirahat yang Tenang di Kota Bangun II
            </h2>

            @if(filled(trim((string) $content)))
                <div>{!! nl2br(e($content)) !!}</div>
            @else
                <p>
                    Berlokasi di Gunung Kelambu, SP 2, Kota Bangun II, <strong class="text-gray-900 font-semibold">{{ $propertyName }}</strong> kami kelola sendiri sebagai tempat istirahat yang tenang setelah perjalanan jauh atau seharian bekerja.
                </p>
                <p>
                    Semua kamar ada di bangunan satu lantai, jadi keluar-masuk gampang tanpa tangga dan berdampingan langsung dengan halaman parkir serta Toko Sembako Arkhan. Yang paling kami jaga sederhana: seprai dan kamar mandi selalu bersih, suasana malam tenang, dan resepsionis mudah dihubungi.
                </p>
            @endif
        </div>

        <div class="lg:col-span-5 bg-sand-50 border border-sand-200/90 rounded-2xl p-5 sm:p-7 reveal-card" style="--card-index: 1;">
            <h3 class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700 mb-4">Ringkasan Properti</h3>
            <dl class="divide-y divide-sand-200">
                @if(($activeRoomCount ?? 0) > 0)
                <div class="py-3.5 first:pt-0 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Kamar Siap Huni</dt>
                    <dd class="font-display text-xl sm:text-2xl font-semibold text-gray-900">{{ $activeRoomCount }} kamar</dd>
                </div>
                @endif
                <div class="py-3.5 first:pt-0 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Tata Bangunan</dt>
                    <dd class="font-display text-lg sm:text-xl font-semibold text-gray-900">1 Lantai</dd>
                </div>
                <div class="py-3.5 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Layanan Resepsionis</dt>
                    <dd class="font-display text-lg sm:text-xl font-semibold text-gray-900">Setiap Hari</dd>
                </div>
                <div class="py-3.5 last:pb-0 flex items-baseline justify-between gap-4">
                    <dt class="text-sm text-gray-600">Kawasan</dt>
                    <dd class="text-sm font-semibold text-gray-900 text-right">Kota Bangun II, Kutai Kartanegara</dd>
                </div>
            </dl>
        </div>
    </div>
</section>

{{-- Prinsip Layanan (Editorial 3 Kolom Rata Kiri) --}}
<section class="border-t border-gray-100 py-10 sm:py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-xl mb-8 sm:mb-10 reveal-heading">
            <div class="flex items-center gap-2.5 mb-2">
                <span class="w-5 h-px bg-earth-600" aria-hidden="true"></span>
                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Yang Kami Jaga</span>
            </div>
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">
                Sederhana, Asal Bikin Betah
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 0;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Suasana Tenang</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Bangunan satu lantai yang tidak bising, pas buat benar-benar istirahat malam setelah perjalanan.
                </p>
            </div>

            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 1;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Kamar Selalu Dibersihkan</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Seprai diganti dan kamar mandi dicek rapi sebelum tamu masuk.
                </p>
            </div>

            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 2;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Harga Terbuka</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Tarif per malam jelas dari awal, tanpa biaya tambahan diam-diam, baik pesan lewat web maupun di resepsionis.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- CTA Section --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 sm:pb-16 reveal-calm">
    <div class="bg-forest-900 rounded-2xl p-6 sm:p-10 lg:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="max-w-xl">
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-white">
                Mau Cek Kamar Kosong?
            </h2>
            <p class="mt-2 text-sm sm:text-base text-sand-200 leading-relaxed text-pretty">
                Lihat pilihan kamar yang tersedia atau langsung chat resepsionis kalau ada yang ingin ditanyakan sebelum berangkat ke Kota Bangun II.
            </p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 shrink-0">
            <a href="{{ route('rooms.index') }}"
               class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 bg-primary-600 text-white rounded-xl font-semibold text-sm sm:text-base hover:bg-primary-500 active:scale-[0.98] transition">
                Lihat Pilihan Kamar
            </a>
            <a href="{{ route('contact.create') }}"
               class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 border border-white/30 text-white rounded-xl font-semibold text-sm sm:text-base hover:bg-white/10 active:scale-[0.98] transition">
                Hubungi Kami
            </a>
        </div>
    </div>
</section>
@endsection
