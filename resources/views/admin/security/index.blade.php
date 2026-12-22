@extends('layouts.admin')

@section('title', 'Keamanan Akun')
@section('page-title', 'Keamanan Akun Admin')

@section('content')
<div class="max-w-4xl space-y-6">
    @if(!empty($freshRecoveryCodes))
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 space-y-3">
            <h2 class="text-base font-semibold text-amber-900">Kode Pemulihan 2FA Baru (Tampil Sekali)</h2>
            <p class="text-sm text-amber-800">Simpan seluruh kode berikut di tempat aman. Kode lama sudah tidak berlaku.</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 font-mono text-sm font-semibold text-gray-900">
                @foreach($freshRecoveryCodes as $code)
                    <div class="bg-white border border-amber-200 rounded-lg py-2 px-3 text-center select-all">{{ $code }}</div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Status 2FA --}}
    <div class="bg-white rounded-2xl border border-gray-100 p-5 sm:p-6 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Autentikasi 2 Langkah (2FA)</h2>
                <p class="text-sm text-gray-600 mt-0.5">
                    @if($admin->hasTwoFactorEnabled())
                        Aktif sejak {{ $admin->two_factor_confirmed_at->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA.
                        Sisa kode pemulihan: <strong>{{ $admin->remainingRecoveryCodesCount() }}</strong>.
                    @else
                        Belum diaktifkan.
                    @endif
                </p>
            </div>
            @if($admin->hasTwoFactorEnabled())
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 w-fit">Aktif</span>
            @else
                <a href="{{ route('admin.two-factor.setup') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-primary-600 text-white text-sm font-semibold hover:bg-primary-700 transition">
                    Aktifkan 2FA Sekarang
                </a>
            @endif
        </div>

        @if($admin->hasTwoFactorEnabled())
            <form method="POST" action="{{ route('admin.security.recovery-codes') }}" class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="regen_password" class="block text-sm font-medium text-gray-700 mb-1">Kata Sandi Admin (untuk buat ulang kode pemulihan)</label>
                    <input type="password" name="current_password" id="regen_password" placeholder="Masukkan kata sandi admin" required
                           class="w-full py-2.5 px-3.5 rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                    @error('current_password', 'regenerateRecoveryCodes')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-gray-900 text-white text-sm font-semibold hover:bg-gray-800 transition cursor-pointer">
                    Buat Ulang Kode Pemulihan
                </button>
            </form>
        @endif
    </div>

    {{-- Ganti Kata Sandi --}}
    <div class="bg-white rounded-2xl border border-gray-100 p-5 sm:p-6 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-4">
        <div>
            <h2 class="text-base font-semibold text-gray-900">Ubah Kata Sandi Admin</h2>
            <p class="text-sm text-gray-600 mt-0.5">Minimal {{ config('security.admin_min_password_length', 12) }} karakter dengan huruf besar, huruf kecil, angka, dan simbol. Mengganti sandi otomatis mengeluarkan sesi di perangkat lain.</p>
        </div>

        <form method="POST" action="{{ route('admin.security.password') }}" class="space-y-4 max-w-lg">
            @csrf
            @method('PUT')

            <div>
                <x-password-input name="current_password" label="Kata Sandi Saat Ini" placeholder="Masukkan kata sandi saat ini" :required="true" autocomplete="current-password" />
            </div>

            <div>
                <x-password-input name="password" label="Kata Sandi Baru" placeholder="Minimal 12 karakter, huruf besar/kecil, angka & simbol" :required="true" autocomplete="new-password" />
            </div>

            <div>
                <x-password-input name="password_confirmation" label="Konfirmasi Kata Sandi Baru" placeholder="Ulangi kata sandi baru" :required="true" autocomplete="new-password" />
            </div>

            <button type="submit" class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-primary-600 text-white text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition cursor-pointer">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>

    {{-- Riwayat Aktivitas Keamanan --}}
    <div class="bg-white rounded-2xl border border-gray-100 p-5 sm:p-6 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-4">
        <div>
            <h2 class="text-base font-semibold text-gray-900">Riwayat Aktivitas Terbaru</h2>
            <p class="text-sm text-gray-600 mt-0.5">15 aktivitas terakhir yang tercatat untuk akun Anda.</p>
        </div>

        <div class="divide-y divide-gray-100">
            @forelse($recentLogs as $log)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-sm">
                    <div class="min-w-0">
                        <p class="font-medium text-gray-900">{{ $log->action }}</p>
                        <p class="text-xs text-gray-500 font-mono">IP: {{ $log->ip_address ?: '-' }}</p>
                    </div>
                    <p class="text-xs text-gray-500 whitespace-nowrap">
                        {{ $log->created_at?->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA
                    </p>
                </div>
            @empty
                <x-empty-state message="Belum ada aktivitas tercatat." />
            @endforelse
        </div>
    </div>
</div>
@endsection
