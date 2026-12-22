<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Program Poin Loyalitas Aktif
    |--------------------------------------------------------------------------
    |
    | Mengaktifkan atau menonaktifkan perolehan dan penukaran poin loyalitas.
    | Dapat diubah langsung melalui Pengaturan Admin (grup: loyalty).
    |
    */

    'enabled' => filter_var(env('LOYALTY_ENABLED', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Earn Rate Percent (Cashback Poin)
    |--------------------------------------------------------------------------
    |
    | Persentase poin yang diperoleh dari eligible_loyalty_amount.
    | Dengan 1 poin = Rp1 dan earn_rate_percent = 5:
    | Transaksi Rp100.000 -> floor(100.000 * 5 / 100) = 5.000 poin (= Rp5.000).
    |
    */

    'earn_rate_percent' => (int) env('LOYALTY_EARN_RATE_PERCENT', 5),

    /*
    |--------------------------------------------------------------------------
    | Point Value (Rupiah)
    |--------------------------------------------------------------------------
    |
    | Nilai tetap 1 poin dalam Rupiah saat redemption:
    | 1 poin = Rp1 (1.000 poin = Rp1.000).
    |
    */

    'point_value' => 1,

    /*
    |--------------------------------------------------------------------------
    | Minimum Redeem
    |--------------------------------------------------------------------------
    |
    | Jumlah minimum poin yang harus dimiliki untuk melakukan redemption.
    | Default: 5.000 poin (= Rp5.000).
    |
    */

    'min_redeem' => (int) env('LOYALTY_MIN_REDEEM', 5000),

    /*
    |--------------------------------------------------------------------------
    | Maximum Redemption Percent
    |--------------------------------------------------------------------------
    |
    | Persentase maksimum subtotal kamar yang dapat dipotong dengan poin.
    |
    */

    'max_redemption_percent' => (int) env('LOYALTY_MAX_REDEMPTION_PERCENT', 20),

    /*
    |--------------------------------------------------------------------------
    | Expiry Months
    |--------------------------------------------------------------------------
    |
    | Jumlah bulan sebelum poin yang diperoleh kedaluwarsa.
    |
    */

    'expiry_months' => (int) env('LOYALTY_EXPIRY_MONTHS', 18),

];
