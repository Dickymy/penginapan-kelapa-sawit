<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Booking Hold Duration
    |--------------------------------------------------------------------------
    |
    | Durasi hold kamar dalam menit setelah booking dibuat.
    | Booking akan expired jika pembayaran belum diterima dalam waktu ini.
    |
    */

    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    */

    'currency' => 'IDR',

    /*
    |--------------------------------------------------------------------------
    | Eligible Sources for Loyalty
    |--------------------------------------------------------------------------
    |
    | Sumber booking yang eligible untuk mendapatkan loyalty points.
    |
    */

    'eligible_sources' => ['website', 'whatsapp', 'walk_in'],

    /*
    |--------------------------------------------------------------------------
    | Check-in & Check-out Time
    |--------------------------------------------------------------------------
    */

    'check_in_time' => env('BOOKING_CHECK_IN_TIME', ''),
    'check_out_time' => env('BOOKING_CHECK_OUT_TIME', '13:00'),
    'earliest_arrival_time' => env('BOOKING_EARLIEST_ARRIVAL_TIME', '06:00'),
    'latest_arrival_time' => env('BOOKING_LATEST_ARRIVAL_TIME', '23:30'),

    /*
    |--------------------------------------------------------------------------
    | Guest Capacity Limits
    |--------------------------------------------------------------------------
    */

    'max_guests_per_room' => (int) env('BOOKING_MAX_GUESTS_PER_ROOM', 4),

    /*
    |--------------------------------------------------------------------------
    | Change & Cancellation Cutoff Windows (Days Before Check-in, WITA)
    |--------------------------------------------------------------------------
    |
    | Batas minimal hari kalender sebelum tanggal check-in bagi member untuk
    | mengajukan perubahan jadwal atau pembatalan.
    | Default perubahan: 2 (H-1 dan hari H tidak bisa mengajukan perubahan).
    | Default pembatalan: 1 (maksimal H-1, dengan aturan refund bertingkat).
    |
    */

    'change_min_days_before_checkin' => max(0, (int) env('BOOKING_CHANGE_MIN_DAYS', 2)),
    'cancel_min_days_before_checkin' => max(0, (int) env('BOOKING_CANCEL_MIN_DAYS', 1)),

    /*
    |--------------------------------------------------------------------------
    | Automatic Stay Completion (After Check-out + Grace Window, WITA)
    |--------------------------------------------------------------------------
    |
    | Booking yang masa menginapnya telah melewati tanggal & jam check-out
    | ditambah masa tenggang akan otomatis diselesaikan (beserta kredit poin
    | loyalitas yang idempoten), selama tidak memiliki pengajuan pending
    | atau tanda needs_attention.
    |
    */

    'auto_complete_enabled' => filter_var(env('BOOKING_AUTO_COMPLETE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'auto_complete_grace_hours' => max(0, (int) env('BOOKING_AUTO_COMPLETE_GRACE_HOURS', 2)),
    'auto_complete_confirmed' => filter_var(env('BOOKING_AUTO_COMPLETE_CONFIRMED', true), FILTER_VALIDATE_BOOLEAN),
];
