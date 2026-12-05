@extends('layouts.public')

@section('title', 'Tentang Kami — ' . $propertyName)
@section('meta_description', 'Mengenal lebih dekat ' . $propertyName . ' di Kota Bangun II, Kutai Kartanegara — penginapan satu lantai yang tenang, bersih, dan nyaman untuk perjalanan dinas maupun keluarga.')

@section('content')
<x-page-header
    variant="plain"
    eyebrow="Profil Properti"
    :title="'Tentang ' . $propertyName"
    subtitle="Tempat istirahat satu lantai yang tenang, bersih, dan mudah dijangkau di Kota Bangun II — melayani tamu perjalanan dinas, pekerja lapangan, maupun kunjungan keluarga."
    :breadcrumbs="[['label' => 'Tentang Kami']]"
/>

{{-- Cerita & Fakta Properti --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        <div class="lg:col-span-7 space-y-4 text-sm sm:text-base text-gray-700 leading-relaxed text-pretty reveal-heading">
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-3">
                Ruang Istirahat yang Bersahaja &amp; Terawat
            </h2>

            @if(filled(trim((string) $content)))
                <div>{!! nl2br(e($content)) !!}</div>
            @else
                <p>
                    Berlokasi di kawasan Kota Bangun II, Kabupaten Kutai Kartanegara, <strong class="text-gray-900 font-semibold">{{ $propertyName }}</strong> hadir sebagai penginapan praktis bagi tamu yang membutuhkan tempat beristirahat yang tenang setelah perjalanan jauh maupun aktivitas kerja seharian.
                </p>
                <p>
                    Seluruh kamar berada pada bangunan satu lantai sehingga mudah diakses tanpa tangga, berdampingan langsung dengan area parkir dan toko kebutuhan harian milik kami. Fokus kami sederhana: menjaga seprai serta kamar mandi tetap bersih, suasana malam tidak bising, dan staf resepsionis mudah dihubungi kapan saja.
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
                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Komitmen Kami</span>
            </div>
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">
                Hal yang Selalu Kami Jaga
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 0;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Suasana Tenang</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Lingkungan penginapan satu lantai yang tertata rapi dan jauh dari kebisingan, mendukung kualitas tidur malam yang baik.
                </p>
            </div>

            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 1;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Kamar Bersih &amp; Terawat</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Setiap kamar dibersihkan dan diperiksa secara rutin sebelum tamu check-in agar selalu segar dan siap ditempati.
                </p>
            </div>

            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 2;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Tarif Jelas Sejak Awal</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Harga kamar per malam tampil terbuka tanpa biaya tersembunyi, baik saat memesan lewat website maupun langsung di resepsionis.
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
                Rencanakan Jadwal Menginap Anda
            </h2>
            <p class="mt-2 text-sm sm:text-base text-sand-200 leading-relaxed text-pretty">
                Cek ketersediaan tipe kamar secara langsung atau hubungi staf kami bila memiliki pertanyaan sebelum tiba di Kota Bangun II.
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
