@extends('layouts.admin')

@php
    $activeLabel = $groupLabels[$group] ?? ucfirst($group);
@endphp

@section('title', 'Pengaturan ' . $activeLabel . ' - Admin')
@section('page-title', 'Pengaturan — ' . $activeLabel)

@section('content')
<div class="w-full space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Pengaturan Properti</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola informasi properti, foto latar khusus halaman Kamar, kontak, waktu menginap, dan SEO.</p>
        </div>
        <a href="{{ route('home') }}" target="_blank"
           class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3.5 py-2 rounded-xl bg-white border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition self-start sm:self-auto shrink-0">
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            Lihat Website Publik
        </a>
    </div>

    {{-- Navigasi Grup Pengaturan --}}
    <nav aria-label="Kategori pengaturan" class="flex items-center gap-2 overflow-x-auto no-scrollbar -mx-4 px-4 sm:mx-0 sm:px-0 pb-1">
        @foreach($groupLabels as $groupKey => $label)
            <a href="{{ route('admin.settings.edit', $groupKey) }}"
               @if($group === $groupKey) aria-current="page" @endif
               class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl text-sm font-semibold border whitespace-nowrap shrink-0 transition
                      {{ $group === $groupKey
                          ? 'bg-primary-600 text-white border-primary-600 shadow-xs'
                          : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @php
        $roomPhotoMap = [];
        if ($group === 'general') {
            foreach ($roomTypesWithImages as $rt) {
                foreach ($rt->images as $ri) {
                    $roomPhotoMap[$ri->id] = [
                        'url' => $ri->medium_url,
                        'thumb' => $ri->thumb_url,
                        'label' => $rt->name . ($ri->is_cover ? ' (Sampul)' : ''),
                    ];
                }
            }
        }
        $focusPositions = collect($focalPoints ?? [])->mapWithKeys(fn ($v, $k) => [$k => $v['position']])->all();
    @endphp

    <form action="{{ route('admin.settings.update', $group) }}"
          method="POST"
          enctype="multipart/form-data"
          class="bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-4 sm:p-6 lg:p-7 space-y-8">
        @csrf
        @method('PUT')

        @if($group === 'general')
            {{-- FOTO LATAR KHUSUS HALAMAN KAMAR (/kamar) --}}
            <section class="pb-8 border-b border-gray-100 space-y-5"
                     @image-uploaded="if ($event.detail.name === 'hero_image' && $event.detail.url) { currentUploadUrl = $event.detail.url; }"
                     x-data="{
                         source: @js(old('hero_source', $heroConfig['source'] ?? 'auto')),
                         roomImageId: @js((int) old('hero_room_image_id', $heroConfig['room_image_id'] ?? 0)),
                         focus: @js(old('hero_image_focus', $heroConfig['focus'] ?? 'center')),
                         photos: @js($roomPhotoMap),
                         focusMap: @js($focusPositions),
                         currentUploadUrl: @js(($currentHero['source'] ?? '') === 'upload' ? ($currentHero['medium_url'] ?? null) : null),
                         autoPreviewUrl: @js(($currentHero['medium_url'] ?? null)),
                         get previewUrl() {
                             if (this.source === 'none') return null;
                             if (this.source === 'room_image' && this.roomImageId && this.photos[this.roomImageId]) {
                                 return this.photos[this.roomImageId].url;
                             }
                             if (this.source === 'upload') return this.currentUploadUrl;
                             return this.autoPreviewUrl;
                         },
                         get focusCss() {
                             return this.focusMap[this.focus] || '50% 50%';
                         }
                     }">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-gray-900">Foto Latar Halaman Kamar (/kamar)</h2>
                    <p class="text-sm text-gray-500 mt-0.5 leading-relaxed">
                        Digunakan khusus sebagai banner judul pada halaman <strong>Kamar</strong>. Halaman lain menggunakan warna solid yang tenang, dan Beranda memiliki ilustrasi penginapan tersendiri.
                    </p>
                </div>

                <input type="hidden" name="hero_source" :value="source">
                <input type="hidden" name="hero_room_image_id" :value="roomImageId || ''">
                <input type="hidden" name="hero_image_focus" :value="focus">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" role="radiogroup" aria-label="Sumber foto latar halaman kamar">
                    <button type="button"
                            @click="source = 'room_image'; if (!roomImageId && Object.keys(photos).length) { roomImageId = parseInt(Object.keys(photos)[0]); }"
                            :class="source === 'room_image' ? 'border-primary-600 bg-primary-50/70 text-primary-900 ring-1 ring-primary-600' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                            class="min-h-[52px] px-4 py-3 rounded-xl border text-left transition cursor-pointer">
                        <span class="block text-sm font-semibold">Foto Tipe Kamar</span>
                        <span class="block text-xs text-gray-500 mt-0.5">Pilih dari foto kamar</span>
                    </button>

                    <button type="button"
                            @click="source = 'upload'"
                            :class="source === 'upload' ? 'border-primary-600 bg-primary-50/70 text-primary-900 ring-1 ring-primary-600' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                            class="min-h-[52px] px-4 py-3 rounded-xl border text-left transition cursor-pointer">
                        <span class="block text-sm font-semibold">Unggah Foto Baru</span>
                        <span class="block text-xs text-gray-500 mt-0.5">File khusus banner</span>
                    </button>

                    <button type="button"
                            @click="source = 'auto'"
                            :class="source === 'auto' ? 'border-primary-600 bg-primary-50/70 text-primary-900 ring-1 ring-primary-600' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                            class="min-h-[52px] px-4 py-3 rounded-xl border text-left transition cursor-pointer">
                        <span class="block text-sm font-semibold">Otomatis</span>
                        <span class="block text-xs text-gray-500 mt-0.5">Sampul kamar utama</span>
                    </button>

                    <button type="button"
                            @click="source = 'none'"
                            :class="source === 'none' ? 'border-primary-600 bg-primary-50/70 text-primary-900 ring-1 ring-primary-600' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                            class="min-h-[52px] px-4 py-3 rounded-xl border text-left transition cursor-pointer">
                        <span class="block text-sm font-semibold">Latar Solid</span>
                        <span class="block text-xs text-gray-500 mt-0.5">Tanpa foto latar</span>
                    </button>
                </div>

                {{-- Full-width 2-Column Workspace: Picker/Uploader on Left + Live Preview & Focal Point on Right --}}
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                    <div class="xl:col-span-7 space-y-4">
                        {{-- Pemilih Foto Tipe Kamar --}}
                        <div x-show="source === 'room_image'" x-cloak class="rounded-2xl border border-gray-200 bg-gray-50/60 p-4 space-y-3">
                            <p class="text-xs font-semibold text-gray-700 uppercase tracking-wider">Klik foto kamar yang ingin ditampilkan sebagai latar judul halaman Kamar:</p>

                            @if($roomTypesWithImages->isEmpty())
                                <p class="text-sm text-gray-500">Belum ada foto tipe kamar. Unggah foto pada menu <a href="{{ route('admin.room-types.index') }}" class="text-primary-700 font-semibold underline">Tipe Kamar</a> atau pilih opsi <strong>Unggah Foto Baru</strong>.</p>
                            @else
                                <div class="space-y-4 max-h-96 overflow-y-auto pr-1 custom-scrollbar">
                                    @foreach($roomTypesWithImages as $rt)
                                        <div>
                                            <p class="text-xs font-semibold text-gray-800 mb-2">{{ $rt->name }} ({{ $rt->images->count() }} foto)</p>
                                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5">
                                                @foreach($rt->images as $ri)
                                                    <button type="button"
                                                            @click="roomImageId = {{ $ri->id }}"
                                                            :class="roomImageId === {{ $ri->id }} ? 'ring-2 ring-primary-600 border-primary-600' : 'border-gray-200 hover:border-gray-400'"
                                                            class="group relative aspect-[16/10] rounded-xl overflow-hidden border bg-gray-200 focus:outline-none cursor-pointer">
                                                        <img src="{{ $ri->thumb_url }}" alt="Foto {{ $rt->name }}" loading="lazy" class="w-full h-full object-cover">
                                                        @if($ri->is_cover)
                                                            <span class="absolute bottom-1.5 left-1.5 px-1.5 py-0.5 rounded bg-black/65 text-xs font-semibold text-white">Sampul</span>
                                                        @endif
                                                        <span x-show="roomImageId === {{ $ri->id }}" x-cloak
                                                              class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-primary-600 text-white flex items-center justify-center shadow">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                        </span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <x-form-error field="hero_room_image_id" />
                        </div>

                        {{-- Unggah Foto Baru --}}
                        <div x-show="source === 'upload'" x-cloak class="space-y-3">
                            <x-image-uploader
                                name="hero_image"
                                directory="settings"
                                :variants="true"
                                :max-width="2200"
                                :quality="0.86"
                                label="Unggah Foto Latar Halaman Kamar"
                                hint="Format JPG, PNG, atau WEBP (maks. {{ config('image.upload_max_mb', 15) }} MB). Disarankan foto lanskap minimal 1600×700 piksel."
                            />
                            <noscript>
                                <input type="file" name="hero_image_file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-700">
                            </noscript>
                        </div>

                        {{-- Info untuk mode Otomatis / Latar Solid --}}
                        <div x-show="source === 'auto'" x-cloak class="rounded-2xl border border-gray-200 bg-gray-50/70 p-4 text-sm text-gray-600 leading-relaxed">
                            Mode <strong>Otomatis</strong> menampilkan foto sampul dari tipe kamar aktif urutan pertama secara otomatis sebagai latar banner halaman Kamar.
                        </div>
                        <div x-show="source === 'none'" x-cloak class="rounded-2xl border border-gray-200 bg-gray-50/70 p-4 text-sm text-gray-600 leading-relaxed">
                            Mode <strong>Latar Solid</strong> menampilkan header halaman Kamar dengan latar warna tenang tanpa foto latar.
                        </div>

                        @if(!empty($currentHero) && ($currentHero['source'] ?? '') === 'upload')
                            <label class="inline-flex items-center gap-2 min-h-[40px] text-xs text-red-600 font-medium cursor-pointer select-none">
                                <input type="checkbox" name="remove_hero_image" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                <span>Hapus file unggahan khusus dari penyimpanan</span>
                            </label>
                        @endif

                        <x-form-error field="hero_image" />
                        <x-form-error field="hero_image_file" />
                        <x-form-error field="hero_image_focus" />
                    </div>

                    {{-- Pratinjau & Titik Fokus Foto (Kolom Kanan) --}}
                    <div class="xl:col-span-5 space-y-4">
                        <template x-if="source !== 'none' && previewUrl">
                            <div class="space-y-4">
                                <div class="rounded-2xl border border-gray-200 overflow-hidden bg-gray-900 shadow-xs">
                                    <div class="aspect-[21/9] relative overflow-hidden">
                                        <img :src="previewUrl"
                                             :style="`object-position: ${focusCss}`"
                                             alt="Pratinjau latar halaman kamar"
                                             class="w-full h-full object-cover transition-[object-position] duration-300">
                                        <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/45 to-transparent flex items-end p-4">
                                            <div class="text-white">
                                                <span class="text-xs uppercase tracking-widest text-amber-200 block">Pratinjau Halaman Kamar</span>
                                                <span class="text-base sm:text-lg font-bold">Tipe Kamar Kami</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="bg-gray-50 rounded-2xl border border-gray-200 p-4">
                                    <p class="text-xs font-semibold text-gray-800 mb-1">Titik Fokus Foto</p>
                                    <p class="text-[11px] text-gray-500 mb-3 leading-snug">Pilih bagian penting foto agar tidak terpotong di layar HP maupun desktop.</p>
                                    <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Titik fokus foto">
                                        @foreach($focalPoints as $fKey => $fInfo)
                                            <button type="button"
                                                    @click="focus = @js($fKey)"
                                                    :class="focus === @js($fKey) ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-100'"
                                                    class="min-h-[38px] px-2 py-1.5 rounded-lg border text-xs font-medium transition cursor-pointer">
                                                {{ $fInfo['label'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="source === 'none' || !previewUrl">
                            <div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50/70 p-6 text-center">
                                <p class="text-sm font-semibold text-gray-700">Pratinjau Banner Halaman Kamar</p>
                                <p class="text-xs text-gray-500 mt-1 leading-relaxed" x-text="source === 'none' ? 'Header halaman Kamar menggunakan latar solid tanpa gambar.' : 'Pilih atau unggah foto untuk melihat pratinjau langsung di sini.'"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </section>
        @endif

        @if($group === 'loyalty')
            <div class="rounded-2xl bg-gray-50 border border-gray-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900">Nilai poin setara Rupiah</p>
                    <p class="text-xs text-gray-500 mt-0.5">Perubahan aturan hanya berlaku untuk transaksi baru.</p>
                </div>
                <a href="{{ route('admin.loyalty.index') }}"
                   class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-white border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-100 transition shrink-0">
                    Lihat Daftar Poin
                </a>
            </div>
        @endif

        @if($group === 'email')
            <div class="rounded-2xl bg-gray-50 border border-gray-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="min-w-0 space-y-1">
                    <p class="text-sm font-semibold text-gray-900">Konfigurasi Pengirim Aktif (.env)</p>
                    <p class="text-xs text-gray-600 break-all">
                        Mailer: <span class="font-mono font-semibold text-gray-800">{{ config('mail.default') }}</span>
                        · From: <span class="font-mono font-semibold text-gray-800">{{ config('mail.from.address') }}</span>
                    </p>
                    <p class="text-xs text-gray-500">Kredensial SMTP/Brevo hanya disimpan di file <code class="font-mono">.env</code> demi keamanan.</p>
                </div>
                <a href="{{ route('admin.email-logs.index') }}"
                   class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 rounded-xl bg-white border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-100 transition shrink-0">
                    Buka Log & Uji Kirim Email
                </a>
            </div>
        @endif

        {{-- Field Pengaturan Teks (Responsive Full-Width Grid) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
            @foreach($fields as $key => $config)
                @php
                    $isFullSpan = ($config['input'] ?? null) === 'textarea' || in_array($key, ['map_url', 'meta_title', 'admin_recipients', 'enabled'], true);
                @endphp
                <div class="{{ $isFullSpan ? 'lg:col-span-2' : '' }}">
                    @if(($config['type'] ?? 'string') === 'boolean')
                        @php $checked = (bool) old($key, $values[$key] ?? ($config['default'] ?? false)); @endphp
                        <label for="{{ $key }}" class="flex items-start justify-between gap-4 p-4 rounded-xl border border-gray-200 bg-gray-50/60 hover:bg-gray-50 transition cursor-pointer">
                            <div class="min-w-0">
                                <span class="block text-sm font-medium text-gray-800">{{ $config['label'] }}</span>
                                @if(!empty($config['hint']))
                                    <span class="block mt-1 text-xs text-gray-500 leading-relaxed">{{ $config['hint'] }}</span>
                                @endif
                            </div>
                            <input type="hidden" name="{{ $key }}" value="0">
                            <input type="checkbox"
                                   name="{{ $key }}"
                                   id="{{ $key }}"
                                   value="1"
                                   @checked($checked)
                                   class="mt-0.5 h-5 w-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">
                        </label>
                        <x-form-error :field="$key" />
                    @else
                        <label for="{{ $key }}" class="block text-sm font-medium text-gray-700 mb-1.5">{{ $config['label'] }}</label>

                        @if(($config['input'] ?? null) === 'textarea')
                            <textarea name="{{ $key }}"
                                      id="{{ $key }}"
                                      rows="{{ $config['rows'] ?? 3 }}"
                                      placeholder="{{ $config['placeholder'] ?? 'Isi ' . strtolower($config['label']) }}"
                                      class="w-full py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm placeholder:text-gray-400 focus:ring-primary-500 focus:border-primary-500">{{ old($key, $values[$key] ?? '') }}</textarea>
                        @elseif($config['type'] === 'url')
                            <input type="url"
                                   name="{{ $key }}"
                                   id="{{ $key }}"
                                   value="{{ old($key, $values[$key] ?? '') }}"
                                   placeholder="{{ $config['placeholder'] ?? 'https://...' }}"
                                   class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm placeholder:text-gray-400 focus:ring-primary-500 focus:border-primary-500">
                        @elseif($config['type'] === 'time')
                            <input type="time"
                                   name="{{ $key }}"
                                   id="{{ $key }}"
                                   value="{{ old($key, $values[$key] ?? '') }}"
                                   class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm focus:ring-primary-500 focus:border-primary-500">
                        @elseif($config['type'] === 'integer')
                            <input type="number"
                                   name="{{ $key }}"
                                   id="{{ $key }}"
                                   @if(isset($config['min'])) min="{{ $config['min'] }}" @endif
                                   @if(isset($config['max'])) max="{{ $config['max'] }}" @endif
                                   value="{{ old($key, $values[$key] ?? '') }}"
                                   class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm focus:ring-primary-500 focus:border-primary-500">
                        @else
                            <input type="text"
                                   name="{{ $key }}"
                                   id="{{ $key }}"
                                   value="{{ old($key, $values[$key] ?? '') }}"
                                   placeholder="{{ $config['placeholder'] ?? 'Isi ' . strtolower($config['label']) }}"
                                   class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm placeholder:text-gray-400 focus:ring-primary-500 focus:border-primary-500">
                        @endif

                        @if(!empty($config['hint']))
                            <p class="mt-1.5 text-xs text-gray-500 leading-relaxed">{{ $config['hint'] }}</p>
                        @endif

                        <x-form-error :field="$key" />
                    @endif
                </div>
            @endforeach
        </div>

        <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:justify-end">
            <x-loading-button loading-text="Menyimpan..." class="w-full sm:w-auto min-h-[44px] justify-center">
                Simpan Pengaturan
            </x-loading-button>
        </div>
    </form>
</div>
@endsection
