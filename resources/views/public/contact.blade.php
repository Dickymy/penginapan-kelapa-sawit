@extends('layouts.public')

@section('title', 'Hubungi Kami — Penginapan Kelapa Sawit')
@section('meta_description', 'Hubungi Penginapan Kelapa Sawit di Kota Bangun II untuk pertanyaan kamar, reservasi khusus, atau bantuan lainnya. Kami siap membantu Anda.')

@section('content')
@php
    $contactAddress = \App\Models\Setting::get('contact', 'address', '') ?: 'Kota Bangun II, Kec. Kota Bangun, Kab. Kutai Kartanegara, Kalimantan Timur';
    $contactWhatsapp = \App\Models\Setting::get('contact', 'whatsapp', '');
    $contactEmail = \App\Models\Setting::get('contact', 'email', '');
    $contactWaUrl = $contactWhatsapp ? \App\Support\WhatsApp::url($contactWhatsapp, 'Halo Penginapan Kelapa Sawit, saya ingin bertanya mengenai penginapan.') : null;
    $contactPhoneNormalized = $contactWhatsapp ? \App\Support\Phone\PhoneNormalizer::normalize($contactWhatsapp) : null;
@endphp

<x-page-header
    variant="plain"
    eyebrow="Layanan Tamu"
    title="Hubungi Kami"
    subtitle="Ada pertanyaan seputar ketersediaan kamar, jadwal kedatangan, atau pemesanan rombongan? Kirim pesan melalui formulir di bawah ini atau hubungi resepsionis kami langsung."
    :breadcrumbs="[['label' => 'Hubungi Kami']]"
/>

<div class="bg-white py-8 sm:py-12">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-2xl border border-gray-200/90 overflow-hidden">
            <div class="grid grid-cols-1 md:grid-cols-12">
                {{-- Contact Info Panel --}}
                <div class="md:col-span-5 bg-forest-900 p-5 sm:p-8 text-white flex flex-col justify-between">
                    <div>
                        <h2 class="font-display text-xl sm:text-2xl font-semibold mb-2">Informasi Kontak</h2>
                        <p class="text-sm text-primary-100 leading-relaxed mb-6 sm:mb-8 text-pretty">
                            Anda juga dapat menghubungi resepsionis kami secara langsung melalui saluran di bawah ini.
                        </p>

                        <div class="space-y-5">
                            {{-- Alamat --}}
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-white/10 text-primary-100 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-white">Alamat</h3>
                                    <p class="mt-1 text-sm text-primary-100 leading-relaxed break-words">{{ $contactAddress }}</p>
                                    <a href="{{ route('location') }}" class="inline-flex items-center gap-1 min-h-[44px] text-xs font-semibold text-primary-200 hover:text-white underline underline-offset-4 transition">
                                        <span>Lihat Peta &amp; Petunjuk Arah</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </div>

                            {{-- Telepon / WhatsApp --}}
                            @if($contactWhatsapp)
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-white/10 text-primary-100 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-white">Telepon / WhatsApp</h3>
                                    @if($contactPhoneNormalized)
                                        <a href="tel:+{{ $contactPhoneNormalized }}" class="mt-0.5 inline-flex items-center min-h-[44px] text-sm text-primary-100 hover:text-white font-mono break-all transition">
                                            {{ $contactWhatsapp }}
                                        </a>
                                    @else
                                        <p class="mt-1 text-sm text-primary-100 font-mono">{{ $contactWhatsapp }}</p>
                                    @endif
                                    @if($contactWaUrl)
                                        <div class="mt-1">
                                            <a href="{{ $contactWaUrl }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 active:scale-[0.98] text-white text-xs sm:text-sm font-bold shadow-xs transition">
                                                <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                                                <span>Chat via WhatsApp</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @endif

                            {{-- Email --}}
                            @if($contactEmail)
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-white/10 text-primary-100 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-white">Email</h3>
                                    <a href="mailto:{{ $contactEmail }}" class="inline-flex items-center min-h-[44px] text-sm text-primary-100 hover:text-white underline underline-offset-4 break-all transition">
                                        {{ $contactEmail }}
                                    </a>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-8 pt-6 border-t border-white/15">
                        <p class="text-xs text-primary-200 leading-relaxed">
                            Ingin mencari jawaban cepat seputar check-in, pembayaran, atau pembatalan?
                            <a href="{{ route('faq') }}" class="font-semibold text-white underline underline-offset-4 hover:text-primary-100">Lihat halaman FAQ</a>.
                        </p>
                    </div>
                </div>

                {{-- Contact Form --}}
                <div class="md:col-span-7 p-5 sm:p-8">
                    <h2 id="contact-form-heading" class="text-xl font-bold text-gray-900 mb-1">Kirim Pesan</h2>
                    <p class="text-sm text-gray-500 mb-6">Isi formulir berikut dan tim kami akan membalas secepatnya.</p>

                    @if(session('success'))
                        <x-alert type="success" :message="session('success')" />
                    @endif

                    <form action="{{ route('contact.store') }}" method="POST" aria-labelledby="contact-form-heading" class="space-y-5">
                        @csrf

                        <div>
                            <label for="name" class="block text-sm font-semibold text-gray-700 mb-1.5">
                                Nama Lengkap <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   name="name"
                                   id="name"
                                   value="{{ old('name') }}"
                                   autocomplete="name"
                                   enterkeyhint="next"
                                   required
                                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                   class="block w-full min-h-[48px] text-base sm:text-sm border-gray-300 rounded-xl px-4 py-2.5 shadow-xs focus:ring-primary-500 focus:border-primary-500">
                            <div id="name-error"><x-form-error field="name" /></div>
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">
                                Alamat Email <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input type="email"
                                   name="email"
                                   id="email"
                                   value="{{ old('email') }}"
                                   autocomplete="email"
                                   autocorrect="off"
                                   autocapitalize="none"
                                   spellcheck="false"
                                   enterkeyhint="next"
                                   required
                                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                   class="block w-full min-h-[48px] text-base sm:text-sm border-gray-300 rounded-xl px-4 py-2.5 shadow-xs focus:ring-primary-500 focus:border-primary-500">
                            <div id="email-error"><x-form-error field="email" /></div>
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-semibold text-gray-700 mb-1.5">
                                No. Telepon / WhatsApp <span class="text-xs font-normal text-gray-500">(Opsional)</span>
                            </label>
                            <input type="tel"
                                   name="phone"
                                   id="phone"
                                   value="{{ old('phone') }}"
                                   inputmode="tel"
                                   autocomplete="tel"
                                   enterkeyhint="next"
                                   placeholder="Contoh: 081234567890"
                                   aria-describedby="phone-help{{ $errors->has('phone') ? ' phone-error' : '' }}"
                                   @error('phone') aria-invalid="true" @enderror
                                   class="block w-full min-h-[48px] text-base sm:text-sm border-gray-300 rounded-xl px-4 py-2.5 shadow-xs focus:ring-primary-500 focus:border-primary-500">
                            <p id="phone-help" class="mt-1 text-xs text-gray-500">Cantumkan nomor WhatsApp aktif agar kami lebih cepat menghubungi Anda.</p>
                            <div id="phone-error"><x-form-error field="phone" /></div>
                        </div>

                        <div>
                            <label for="subject" class="block text-sm font-semibold text-gray-700 mb-1.5">
                                Subjek <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   name="subject"
                                   id="subject"
                                   value="{{ old('subject') }}"
                                   enterkeyhint="next"
                                   placeholder="Contoh: Pertanyaan ketersediaan kamar"
                                   required
                                   @error('subject') aria-invalid="true" aria-describedby="subject-error" @enderror
                                   class="block w-full min-h-[48px] text-base sm:text-sm border-gray-300 rounded-xl px-4 py-2.5 shadow-xs focus:ring-primary-500 focus:border-primary-500">
                            <div id="subject-error"><x-form-error field="subject" /></div>
                        </div>

                        <div>
                            <label for="message" class="block text-sm font-semibold text-gray-700 mb-1.5">
                                Pesan <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <textarea id="message"
                                      name="message"
                                      rows="4"
                                      required
                                      placeholder="Tuliskan pertanyaan atau kebutuhan Anda di sini..."
                                      @error('message') aria-invalid="true" aria-describedby="message-error" @enderror
                                      class="block w-full text-base sm:text-sm border-gray-300 rounded-xl px-4 py-3 shadow-xs focus:ring-primary-500 focus:border-primary-500">{{ old('message') }}</textarea>
                            <div id="message-error"><x-form-error field="message" /></div>
                        </div>

                        <div class="pt-1">
                            <x-loading-button text="Kirim Pesan" loading-text="Mengirim pesan..." class="w-full min-h-[48px] py-3 text-base sm:text-sm" />
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
