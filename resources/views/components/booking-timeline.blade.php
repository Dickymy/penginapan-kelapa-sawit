@props(['booking'])

@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;

    $histories = $booking->statusHistories ?? collect();
    $historyTime = function (string $status) use ($histories) {
        return $histories->firstWhere('to_status', $status)?->created_at;
    };

    $bookedAt = $booking->created_at;
    $confirmedAt = $historyTime(BookingStatus::Confirmed->value);
    $checkedInAt = $booking->checked_in_at ?? $historyTime(BookingStatus::CheckedIn->value);
    $checkedOutAt = $booking->checked_out_at
        ?? $historyTime(BookingStatus::CheckedOut->value)
        ?? $historyTime(BookingStatus::Completed->value);

    $checkInLabel = \App\Support\StayTimes::checkInLabel();
    $checkOutLabel = \App\Support\StayTimes::checkOutLabel();

    $status = $booking->status;
    $isTerminalException = in_array($status, [
        BookingStatus::Cancelled,
        BookingStatus::Expired,
        BookingStatus::NoShow,
    ], true);

    $steps = [];

    if ($isTerminalException) {
        $steps[] = [
            'label' => 'Pesanan dibuat',
            'state' => 'done',
            'detail' => $bookedAt ? $bookedAt->translatedFormat('d M Y, H:i') . ' WITA' : null,
        ];

        if ($confirmedAt || $booking->payment_status === PaymentStatus::Paid) {
            $steps[] = [
                'label' => 'Pembayaran diterima',
                'state' => 'done',
                'detail' => $confirmedAt ? $confirmedAt->translatedFormat('d M Y, H:i') . ' WITA' : 'Pembayaran telah dikonfirmasi',
            ];
        }

        $terminalAt = $booking->cancelled_at ?? $historyTime($status->value);
        $terminalLabel = match ($status) {
            BookingStatus::Cancelled => 'Booking dibatalkan',
            BookingStatus::Expired => 'Waktu pembayaran berakhir',
            BookingStatus::NoShow => 'Tamu tidak hadir',
            default => $status->label(),
        };
        $terminalDetail = $terminalAt ? $terminalAt->translatedFormat('d M Y, H:i') . ' WITA' : null;
        if ($booking->cancellation_reason && $status === BookingStatus::Cancelled) {
            $terminalDetail = $terminalDetail
                ? $terminalDetail . ' · ' . $booking->cancellation_reason
                : $booking->cancellation_reason;
        }

        $steps[] = [
            'label' => $terminalLabel,
            'state' => 'terminal',
            'detail' => $terminalDetail,
        ];
    } else {
        $stageRank = match ($status) {
            BookingStatus::PendingPayment => 1,
            BookingStatus::Confirmed => 2,
            BookingStatus::CheckedIn => 3,
            BookingStatus::CheckedOut, BookingStatus::Completed => 4,
            default => 1,
        };

        $steps = [
            [
                'label' => 'Dipesan',
                'state' => 'done',
                'detail' => $bookedAt ? $bookedAt->translatedFormat('d M Y, H:i') . ' WITA' : null,
            ],
            [
                'label' => 'Dibayar',
                'state' => $stageRank >= 2 ? 'done' : 'current',
                'detail' => $stageRank >= 2
                    ? ($confirmedAt ? $confirmedAt->translatedFormat('d M Y, H:i') . ' WITA' : 'Pembayaran dikonfirmasi')
                    : 'Menunggu penyelesaian pembayaran',
            ],
            [
                'label' => 'Check-in',
                'state' => $stageRank >= 3 ? 'done' : ($stageRank === 2 ? 'current' : 'upcoming'),
                'detail' => $stageRank >= 3
                    ? ($checkedInAt ? $checkedInAt->translatedFormat('d M Y, H:i') . ' WITA' : 'Sudah check-in')
                    : $checkInLabel . ' · ' . $booking->check_in->translatedFormat('d M Y'),
            ],
            [
                'label' => 'Check-out & Selesai',
                'state' => $stageRank >= 4 ? 'done' : ($stageRank === 3 ? 'current' : 'upcoming'),
                'detail' => $stageRank >= 4
                    ? ($checkedOutAt ? $checkedOutAt->translatedFormat('d M Y, H:i') . ' WITA' : 'Kunjungan selesai')
                    : $checkOutLabel . ' · ' . $booking->check_out->translatedFormat('d M Y'),
            ],
        ];
    }
@endphp

<x-member-section title="Progres Pesanan">
    <div class="px-4 py-4 sm:px-5">
        <ol class="space-y-0" aria-label="Linimasa status pesanan">
            @foreach($steps as $index => $step)
                @php
                    $isLast = $loop->last;
                    $state = $step['state'];
                    $nextState = ! $isLast ? $steps[$index + 1]['state'] : null;
                    $connectorDone = $state === 'done' && in_array($nextState, ['done', 'current'], true);
                @endphp
                <li class="relative flex items-start gap-3 {{ $isLast ? '' : 'pb-5' }}">
                    {{-- Vertical Connector --}}
                    @if(! $isLast)
                        <span class="absolute left-[9px] top-5 bottom-0 w-0.5 {{ $connectorDone ? 'bg-primary-200' : 'bg-gray-200' }}" aria-hidden="true"></span>
                    @endif

                    {{-- Step Marker --}}
                    <span class="relative z-10 mt-0.5 w-5 h-5 rounded-full flex items-center justify-center shrink-0
                        @if($state === 'done') bg-primary-600 text-white
                        @elseif($state === 'current') bg-primary-50 border-2 border-primary-600
                        @elseif($state === 'terminal') bg-red-50 border-2 border-red-300
                        @else bg-white border-2 border-gray-200
                        @endif" aria-hidden="true">
                        @if($state === 'done')
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        @elseif($state === 'current')
                            <span class="w-2 h-2 rounded-full bg-primary-600"></span>
                        @elseif($state === 'terminal')
                            <span class="w-2 h-2 rounded-full bg-red-500"></span>
                        @endif
                    </span>

                    {{-- Step Copy --}}
                    <div class="min-w-0 flex-1 pt-0.5">
                        <p class="text-sm leading-tight {{ in_array($state, ['done', 'current'], true) ? 'font-semibold text-gray-900' : ($state === 'terminal' ? 'font-semibold text-red-700' : 'font-medium text-gray-400') }}">
                            {{ $step['label'] }}
                        </p>
                        @if($step['detail'])
                            <p class="mt-0.5 text-xs leading-relaxed {{ $state === 'upcoming' ? 'text-gray-400' : 'text-gray-500' }}">
                                {{ $step['detail'] }}
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</x-member-section>
