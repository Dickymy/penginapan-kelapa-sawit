<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Aktifkan 2FA Admin — Penginapan Kelapa Sawit</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center font-sans py-8 px-4">
    <x-toast />
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 sm:p-8 space-y-5">
            <div class="text-center">
                <div class="w-12 h-12 mx-auto rounded-full bg-primary-50 text-primary-700 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <h1 class="text-xl font-bold text-gray-900">Aktifkan Verifikasi 2 Langkah (2FA)</h1>
                <p class="text-sm text-gray-600 mt-1 leading-relaxed">
                    Semua akun admin wajib menggunakan aplikasi authenticator (Google Authenticator, Authy, atau Microsoft Authenticator).
                </p>
            </div>

            @if ($errors->any())
                <x-alert type="error" :message="$errors->first()" />
            @endif

            <div class="space-y-4">
                <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-center space-y-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">1. Pindai Kode QR</p>
                    <div class="inline-block bg-white p-3 rounded-xl border border-gray-200">
                        {!! $qrSvg !!}
                    </div>
                    <div class="text-left bg-white border border-gray-200 rounded-xl p-3.5 space-y-2.5"
                         x-data="{
                             copied: false,
                             secret: @js($secret),
                             copySecret() {
                                 const done = () => {
                                     this.copied = true;
                                     $dispatch('toast', { type: 'success', message: 'Kode manual berhasil disalin.' });
                                     setTimeout(() => { this.copied = false; }, 2500);
                                 };
                                 if (navigator.clipboard && navigator.clipboard.writeText) {
                                     navigator.clipboard.writeText(this.secret).then(done).catch(() => this.fallbackCopy(done));
                                 } else {
                                     this.fallbackCopy(done);
                                 }
                             },
                             fallbackCopy(done) {
                                 const ta = document.createElement('textarea');
                                 ta.value = this.secret;
                                 ta.setAttribute('readonly', '');
                                 ta.style.position = 'fixed';
                                 ta.style.opacity = '0';
                                 document.body.appendChild(ta);
                                 ta.select();
                                 try { document.execCommand('copy'); done(); } catch (_) {}
                                 document.body.removeChild(ta);
                             }
                         }">
                        <p class="text-xs text-gray-500">Buka dari HP? Salin kode manual ini lalu tempel di Google Authenticator:</p>
                        <p class="font-mono text-xs sm:text-sm font-semibold text-gray-900 break-all select-all bg-gray-50 border border-gray-100 rounded-lg px-3 py-2">{{ $secret }}</p>
                        <button type="button"
                                @click="copySecret()"
                                class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border text-sm font-semibold transition active:scale-[0.98] cursor-pointer"
                                :class="copied ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-white border-gray-300 text-gray-800 hover:bg-gray-50'">
                            <svg x-show="!copied" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                            <svg x-show="copied" x-cloak class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span x-text="copied ? 'Kode Tersalin' : 'Salin Kode Manual'">Salin Kode Manual</span>
                        </button>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.two-factor.confirm') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
                    @csrf
                    <div>
                        <label for="code" class="block text-sm font-medium text-gray-700 mb-1">2. Masukkan kode 6 digit dari aplikasi</label>
                        <input type="text"
                               name="code"
                               id="code"
                               inputmode="numeric"
                               autocomplete="one-time-code"
                               maxlength="10"
                               placeholder="000000"
                               required
                               autofocus
                               class="block w-full text-center font-mono text-xl tracking-[0.35em] py-3 px-4 rounded-xl border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>

                    <button type="submit"
                            :disabled="submitting"
                            class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 bg-primary-600 text-white rounded-xl font-semibold hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-60 cursor-pointer">
                        <span x-show="!submitting">Aktifkan 2FA &amp; Lanjutkan</span>
                        <span x-show="submitting" x-cloak>Memverifikasi...</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.logout') }}" class="text-center pt-2 border-t border-gray-100">
                    @csrf
                    <button type="submit" class="text-xs text-gray-500 hover:text-gray-800 py-2 px-3 cursor-pointer">
                        Keluar dari akun admin
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
