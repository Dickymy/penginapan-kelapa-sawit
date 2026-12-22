<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kode Pemulihan 2FA — Penginapan Kelapa Sawit</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center font-sans py-8 px-4">
    <x-toast />
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 sm:p-8 space-y-5">
            <div class="text-center">
                <h1 class="text-xl font-bold text-gray-900">Simpan Kode Pemulihan Anda</h1>
                <p class="text-sm text-gray-600 mt-1 leading-relaxed">
                    Kode berikut hanya ditampilkan <strong>satu kali</strong>. Simpan di tempat aman (catatan offline atau password manager) jika suatu saat HP Anda hilang.
                </p>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 space-y-3"
                 x-data="{
                     copied: false,
                     allCodes: @js(implode("\n", $codes)),
                     copyAll() {
                         const done = () => {
                             this.copied = true;
                             $dispatch('toast', { type: 'success', message: 'Semua kode pemulihan berhasil disalin.' });
                             setTimeout(() => { this.copied = false; }, 2500);
                         };
                         if (navigator.clipboard && navigator.clipboard.writeText) {
                             navigator.clipboard.writeText(this.allCodes).then(done).catch(() => this.fallbackCopy(done));
                         } else {
                             this.fallbackCopy(done);
                         }
                     },
                     fallbackCopy(done) {
                         const ta = document.createElement('textarea');
                         ta.value = this.allCodes;
                         ta.setAttribute('readonly', '');
                         ta.style.position = 'fixed';
                         ta.style.opacity = '0';
                         document.body.appendChild(ta);
                         ta.select();
                         try { document.execCommand('copy'); done(); } catch (_) {}
                         document.body.removeChild(ta);
                     }
                 }">
                <div class="grid grid-cols-2 gap-2.5 font-mono text-sm font-semibold text-gray-900">
                    @foreach($codes as $code)
                        <div class="bg-white border border-amber-200/80 rounded-lg py-2 px-3 text-center select-all">{{ $code }}</div>
                    @endforeach
                </div>
                <button type="button"
                        @click="copyAll()"
                        class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border text-sm font-semibold transition active:scale-[0.98] cursor-pointer"
                        :class="copied ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-white border-amber-300 text-amber-900 hover:bg-amber-100/50'">
                    <svg x-show="!copied" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <svg x-show="copied" x-cloak class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span x-text="copied ? 'Semua Kode Tersalin' : 'Salin Semua Kode'">Salin Semua Kode</span>
                </button>
            </div>

            <a href="{{ route('admin.dashboard') }}"
               class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 bg-primary-600 text-white rounded-xl font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                Saya Sudah Menyimpan Kode, Masuk ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>
