@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

@if($isApproved)
    <p style="margin:0 0 16px 0;">
        {{ $isCancellation ? 'Pengajuan pembatalan' : 'Pengajuan perubahan' }} untuk booking <strong>{{ $bookingCode }}</strong> sudah kami <strong>setujui</strong>.
    </p>

    @if($priceDifference > 0 && $payUrl)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#fefce8;border:1px solid #fde68a;border-radius:8px;margin:0 0 18px 0;">
            <tr>
                <td style="padding:14px 18px;font-size:14px;line-height:1.55;color:#713f12;">
                    Terdapat selisih tambahan sebesar <strong>{{ $priceDifferenceFormatted }}</strong>. Perubahan baru aktif setelah selisih tagihan ini dilunasi.
                </td>
            </tr>
        </table>
        <p style="margin:0 0 14px 0;">
            <a href="{{ $payUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
                Bayar selisih sekarang
            </a>
        </p>
        <p class="email-muted" style="margin:0;font-size:13px;color:#4b5563;">
            Atau <a href="{{ $detailUrl }}" style="color:#15803d;">lihat detail booking Anda</a>.
        </p>
    @elseif($priceDifference < 0)
        <p style="margin:0 0 18px 0;">
            Terdapat selisih pengembalian dana sebesar <strong>{{ $priceDifferenceFormatted }}</strong>. Tim kami akan memproses refund ke rekening Anda.
        </p>
        <p style="margin:0;">
            <a href="{{ $detailUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
                Lihat detail booking
            </a>
        </p>
    @else
        <p style="margin:0 0 18px 0;">
            Data pemesanan Anda sudah diperbarui di sistem kami.
        </p>
        <p style="margin:0;">
            <a href="{{ $detailUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
                Lihat detail booking
            </a>
        </p>
    @endif
@else
    <p style="margin:0 0 16px 0;">
        {{ $isCancellation ? 'Pengajuan pembatalan' : 'Pengajuan perubahan' }} untuk booking <strong>{{ $bookingCode }}</strong> belum dapat kami setujui.
    </p>

    @if($adminNotes)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border-left:3px solid #9ca3af;border-radius:4px;margin:0 0 18px 0;">
            <tr>
                <td style="padding:12px 16px;font-size:14px;line-height:1.55;color:#374151;" class="email-text">
                    <span class="email-muted" style="display:block;font-size:12px;color:#6b7280;margin-bottom:4px;">Catatan dari penginapan:</span>
                    {{ $adminNotes }}
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:0 0 18px 0;">
        Booking Anda tetap aktif dengan jadwal dan kamar semula.
    </p>

    <p style="margin:0;">
        <a href="{{ $detailUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
            Lihat detail booking
        </a>
    </p>
@endif
@endsection
