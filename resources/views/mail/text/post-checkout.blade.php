@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

Terima kasih sudah menginap di {{ $property['property_name'] }} pada {{ $dateRange }}. Semoga istirahat Anda nyaman dan perjalanan pulang berjalan lancar.

Kalau ada waktu sebentar, boleh bagikan kesan singkat Anda soal kamar atau pelayanan kami? Masukan Anda sangat membantu kami menjaga kualitas untuk tamu berikutnya.

{{ $hasMemberAccount ? 'Tulis ulasan singkat' : 'Kirim masukan' }}:
{!! $reviewUrl !!}

Sampai jumpa lagi jika sedang berkunjung ke Kota Bangun II.
@endsection
