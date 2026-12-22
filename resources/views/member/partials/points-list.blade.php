@if($transactions->isNotEmpty())
    {{-- Desktop Table --}}
    <div class="hidden md:block">
        <x-member-section title="Riwayat Transaksi Poin">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 border-b border-gray-100">
                    <tr>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Tanggal</th>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Keterangan</th>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Jenis</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Mutasi</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Saldo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($transactions as $tx)
                        @php
                            $linkedBooking = ($tx->booking && (int) $tx->booking->user_id === (int) auth()->id()) ? $tx->booking : null;
                        @endphp
                        <tr class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-5 py-3.5 text-gray-500 whitespace-nowrap tabular-nums">{{ $tx->created_at->translatedFormat('d M Y, H:i') }} WITA</td>
                            <td class="px-5 py-3.5">
                                <p class="text-gray-900 font-medium">{{ $tx->description }}</p>
                                @if($linkedBooking)
                                    <a href="{{ route('member.bookings.show', $linkedBooking) }}"
                                       class="mt-0.5 inline-flex items-center gap-1 text-xs font-medium text-primary-700 hover:text-primary-800 hover:underline underline-offset-2">
                                        <span class="font-mono">{{ $linkedBooking->booking_code }}</span>
                                        <span aria-hidden="true">&rsaquo;</span>
                                    </a>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-gray-500 whitespace-nowrap">{{ $tx->type->label() }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold tabular-nums whitespace-nowrap {{ $tx->points > 0 ? 'text-primary-700' : 'text-red-600' }}">
                                {{ $tx->points > 0 ? '+' : '' }}{{ number_format($tx->points, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-gray-700 tabular-nums whitespace-nowrap">{{ number_format($tx->balance_after, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-member-section>
    </div>

    {{-- Mobile Compact Ledger List --}}
    <div class="md:hidden">
        <x-member-section title="Riwayat Transaksi Poin">
            @foreach($transactions as $tx)
                @php
                    $linkedBooking = ($tx->booking && (int) $tx->booking->user_id === (int) auth()->id()) ? $tx->booking : null;
                @endphp
                <div class="px-4 py-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-gray-900 leading-snug min-w-0 flex-1">{{ $tx->description }}</p>
                        <span class="text-sm font-semibold tabular-nums shrink-0 {{ $tx->points > 0 ? 'text-primary-700' : 'text-red-600' }}">
                            {{ $tx->points > 0 ? '+' : '' }}{{ number_format($tx->points, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="mt-1 flex items-center justify-between gap-2 text-xs text-gray-500">
                        <span class="truncate">{{ $tx->created_at->translatedFormat('d M Y') }} &middot; {{ $tx->type->label() }}</span>
                        <span class="tabular-nums shrink-0">Saldo {{ number_format($tx->balance_after, 0, ',', '.') }}</span>
                    </div>
                    @if($linkedBooking)
                        <div class="mt-1.5">
                            <a href="{{ route('member.bookings.show', $linkedBooking) }}"
                               class="inline-flex items-center gap-1 py-0.5 text-xs font-medium text-primary-700 hover:text-primary-800 hover:underline underline-offset-2">
                                <span>Lihat booking</span>
                                <span class="font-mono">{{ $linkedBooking->booking_code }}</span>
                                <span aria-hidden="true">&rsaquo;</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </x-member-section>
    </div>

    <x-member-pagination :paginator="$transactions" item-label="transaksi" />
@else
    <section class="bg-white rounded-xl border border-gray-200/90 px-5 py-8 text-center">
        @if($filter === 'in')
            <p class="text-sm font-semibold text-gray-900">Belum ada poin masuk</p>
            <p class="mt-1 text-xs sm:text-sm text-gray-500">Poin masuk otomatis setelah kunjungan Anda selesai.</p>
        @elseif($filter === 'out')
            <p class="text-sm font-semibold text-gray-900">Belum ada poin terpakai</p>
            <p class="mt-1 text-xs sm:text-sm text-gray-500">Poin yang Anda tukarkan saat memesan kamar akan tercatat di sini.</p>
        @else
            <p class="text-sm font-semibold text-gray-900">Belum ada riwayat transaksi poin</p>
            <p class="mt-1 text-xs sm:text-sm text-gray-500">Setiap kunjungan yang selesai akan menambah poin pada akun Anda.</p>
        @endif
    </section>
@endif
