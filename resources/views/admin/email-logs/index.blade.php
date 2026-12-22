@extends('layouts.admin')

@section('title', 'Log Email - Admin')
@section('page-title', 'Log & Uji Kirim Email')

@section('content')
<div class="w-full space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Log Pengiriman Email</h1>
            <p class="text-sm text-gray-500 mt-1">Pantau status email keluar, kirim ulang email yang gagal, uji konfigurasi, dan pratinjau template.</p>
        </div>
        <a href="{{ route('admin.settings.edit', 'email') }}"
           class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 rounded-xl bg-white border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition self-start sm:self-auto shrink-0">
            Pengaturan Notifikasi Email
        </a>
    </div>

    {{-- Summary KPI --}}
    <div class="grid grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
            <p class="text-xs font-medium text-gray-500">Terkirim</p>
            <p class="text-xl sm:text-2xl font-bold text-primary-700 mt-1">{{ number_format($counts['sent'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
            <p class="text-xs font-medium text-gray-500">Antre</p>
            <p class="text-xl sm:text-2xl font-bold text-amber-600 mt-1">{{ number_format($counts['queued'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
            <p class="text-xs font-medium text-gray-500">Gagal</p>
            <p class="text-xl sm:text-2xl font-bold text-red-600 mt-1">{{ number_format($counts['failed'], 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Uji Kirim & Pratinjau Template --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <form action="{{ route('admin.email-logs.send-test') }}" method="POST"
              class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-3">
            @csrf
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Uji Kirim Email</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Mailer aktif: <span class="font-mono font-semibold text-gray-700">{{ config('mail.default') }}</span>
                    · From: <span class="font-mono text-gray-700 break-all">{{ config('mail.from.address') }}</span>
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-2.5">
                <div class="flex-1 min-w-0">
                    <label for="test_email" class="sr-only">Email tujuan uji kirim</label>
                    <input type="email"
                           id="test_email"
                           name="email"
                           required
                           value="{{ old('email', $defaultTestEmail) }}"
                           placeholder="nama@email.com"
                           class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm focus:ring-primary-500 focus:border-primary-500">
                    <x-form-error field="email" />
                </div>
                <x-loading-button loading-text="Mengirim..." class="w-full sm:w-auto min-h-[44px] justify-center shrink-0">
                    Kirim Uji Coba
                </x-loading-button>
            </div>
        </form>

        <div class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-3">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Pratinjau Template Email</h2>
                <p class="text-xs text-gray-500 mt-0.5">Buka di tab baru untuk melihat tampilan tanpa mengirim email.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($previewTypes as $pKey => $pLabel)
                    <a href="{{ route('admin.email-logs.preview', $pKey) }}"
                       target="_blank"
                       class="inline-flex items-center min-h-[36px] px-3 py-1.5 rounded-lg border border-gray-200 bg-gray-50 text-xs font-medium text-gray-700 hover:bg-primary-50 hover:text-primary-700 hover:border-primary-200 transition">
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.email-logs.index') }}"
          class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div>
            <label for="filter_q" class="sr-only">Cari email atau kode booking</label>
            <input type="text"
                   id="filter_q"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Cari email, subjek, kode booking..."
                   class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm focus:ring-primary-500 focus:border-primary-500">
        </div>
        <div>
            <label for="filter_type" class="sr-only">Filter jenis email</label>
            <select id="filter_type" name="type"
                    class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm focus:ring-primary-500 focus:border-primary-500">
                <option value="">Semua Jenis Email</option>
                @foreach($typeLabels as $tKey => $tLabel)
                    <option value="{{ $tKey }}" @selected(request('type') === $tKey)>{{ $tLabel }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter_status" class="sr-only">Filter status</label>
            <select id="filter_status" name="status"
                    class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs text-sm focus:ring-primary-500 focus:border-primary-500">
                <option value="">Semua Status</option>
                @foreach($statusLabels as $sKey => $sLabel)
                    <option value="{{ $sKey }}" @selected(request('status') === $sKey)>{{ $sLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="flex-1 min-h-[44px] px-4 py-2 rounded-xl bg-primary-600 text-white text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                Filter
            </button>
            @if(request()->hasAny(['q', 'type', 'status']))
                <a href="{{ route('admin.email-logs.index') }}"
                   class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200 transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    @php
        $badgeClass = fn (string $status) => match ($status) {
            'sent' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'queued' => 'bg-amber-50 text-amber-700 border-amber-200',
            'failed' => 'bg-red-50 text-red-700 border-red-200',
            default => 'bg-gray-100 text-gray-700 border-gray-200',
        };
    @endphp

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 border-b border-gray-100">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Waktu</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Jenis & Subjek</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Penerima</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Status</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-primary-50/40 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-gray-600">
                                <div>{{ ($log->sent_at ?? $log->queued_at ?? $log->created_at)?->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA</div>
                                @if($log->booking)
                                    <a href="{{ route('admin.bookings.show', $log->booking) }}"
                                       class="font-mono text-primary-700 hover:underline mt-0.5 inline-block">
                                        {{ $log->booking->booking_code }}
                                    </a>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 max-w-xs">
                                <p class="font-medium text-gray-900">{{ $log->type_label }}</p>
                                @if($log->subject)
                                    <p class="text-xs text-gray-500 truncate mt-0.5" title="{{ $log->subject }}">{{ $log->subject }}</p>
                                @endif
                                @if($log->error)
                                    <p class="text-xs text-red-600 mt-1 break-words">{{ \Illuminate\Support\Str::limit($log->error, 120) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-700 break-all">
                                {{ $log->to_email }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeClass($log->status) }}">
                                    {{ $log->status_label }}
                                </span>
                                @if($log->attempts > 1)
                                    <span class="block text-[11px] text-gray-400 mt-0.5">{{ $log->attempts }}x kirim</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if($log->canResend())
                                    <form action="{{ route('admin.email-logs.resend', $log) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center min-h-[36px] px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                            Kirim Ulang
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12">
                                <x-empty-state message="Belum ada catatan pengiriman email." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse($logs as $log)
            <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-900">{{ $log->type_label }}</p>
                        <p class="text-xs text-gray-500 break-all mt-0.5">{{ $log->to_email }}</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border shrink-0 {{ $badgeClass($log->status) }}">
                        {{ $log->status_label }}
                    </span>
                </div>

                @if($log->subject)
                    <p class="text-xs text-gray-600 leading-relaxed break-words">{{ $log->subject }}</p>
                @endif

                @if($log->error)
                    <p class="text-xs text-red-600 bg-red-50 border border-red-100 rounded-lg p-2.5 break-words">{{ \Illuminate\Support\Str::limit($log->error, 160) }}</p>
                @endif

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100 text-xs text-gray-500">
                    <div class="min-w-0">
                        <span>{{ ($log->sent_at ?? $log->queued_at ?? $log->created_at)?->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA</span>
                        @if($log->booking)
                            · <a href="{{ route('admin.bookings.show', $log->booking) }}" class="font-mono text-primary-700 font-medium">{{ $log->booking->booking_code }}</a>
                        @endif
                    </div>
                    @if($log->canResend())
                        <form action="{{ route('admin.email-logs.resend', $log) }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit"
                                    class="min-h-[40px] px-3.5 py-2 rounded-xl border border-gray-200 bg-gray-50 text-xs font-semibold text-gray-700 active:bg-gray-100 transition">
                                Kirim Ulang
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <x-empty-state message="Belum ada catatan pengiriman email." />
        @endforelse
    </div>

    @if($logs->hasPages())
        <div>{{ $logs->links() }}</div>
    @endif
</div>
@endsection
