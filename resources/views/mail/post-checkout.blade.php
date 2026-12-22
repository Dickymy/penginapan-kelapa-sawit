@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

<p style="margin:0 0 14px 0;">
    Terima kasih sudah menginap di {{ $property['property_name'] }} pada {{ $dateRange }}. Semoga istirahat Anda nyaman dan perjalanan pulang berjalan lancar.
</p>

<p style="margin:0 0 20px 0;">
    Kalau ada waktu sebentar, boleh bagikan kesan singkat Anda soal kamar atau pelayanan kami? Masukan Anda sangat membantu kami menjaga kualitas untuk tamu berikutnya.
</p>

<p style="margin:0 0 18px 0;">
    <a href="{{ $reviewUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        {{ $hasMemberAccount ? 'Tulis ulasan singkat' : 'Kirim masukan ke kami' }}
    </a>
</p>

<p class="email-muted" style="margin:0;font-size:14px;color:#4b5563;">
    Sampai jumpa lagi jika sedang berkunjung ke Kota Bangun II.
</p>
@endsection
