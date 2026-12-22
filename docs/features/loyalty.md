# Feature: Loyalty Points — Penginapan Kelapa Sawit

> **Sumber:** `app/Services/LoyaltyPointService.php`, `config/loyalty.php`, `app/Models/LoyaltyTransaction.php`

---

## Konfigurasi

**Sumber Aturan:** `Setting::get('loyalty', ...)` (Admin Settings → Poin Loyalitas) dengan fallback ke `config/loyalty.php`.

| Parameter | Env Key | Default | Keterangan |
|---|---|---|---|
| enabled | `LOYALTY_ENABLED` | `true` | Mengaktifkan/menonaktifkan program poin |
| earn_rate_percent | `LOYALTY_EARN_RATE_PERCENT` | `5` | Cashback 5% dari `eligible_loyalty_amount` |
| point_value | *(tetap)* | `1` | Nilai permanen: **1 poin = Rp1** (`1.000 poin = Rp1.000`) |
| min_redeem | `LOYALTY_MIN_REDEEM` | `5000` | Minimum 5.000 poin (`Rp5.000`) untuk redeem |
| max_redemption_percent | `LOYALTY_MAX_REDEMPTION_PERCENT` | `20` | Maks 20% dari subtotal kamar |
| expiry_months | `LOYALTY_EXPIRY_MONTHS` | `18` | Poin kedaluwarsa setelah 18 bulan |

---

## Earn (Mendapat Poin)

**File:** `app/Services/LoyaltyPointService.php::awardForCompletedBooking()`

**Kondisi:**
- Program poin aktif (`enabled = true`)
- Booking harus berstatus `Completed`
- Booking harus memiliki `user_id` (member, klaim guest booking, atau booking manual yang dikaitkan ke member)
- Source booking harus eligible: `website`, `whatsapp`, `walk_in` (OTA tidak eligible V1)
- Idempotency key: `"earn:booking:{$booking->id}"` — tidak bisa dobel

**Formula (1 Poin = Rp1):**
```
poin = floor(eligible_loyalty_amount * earn_rate_percent / 100)
```

Contoh (cashback 5%):
- Transaksi `Rp100.000` → `+5.000 poin` (= `Rp5.000`)
- Transaksi `Rp150.000` → `+7.500 poin` (= `Rp7.500`)
- Transaksi `Rp200.000` → `+10.000 poin` (= `Rp10.000`)

`eligible_loyalty_amount` adalah total setelah diskon (promo atau poin) — disimpan sebagai snapshot di booking.

---

## Redeem (Menggunakan Poin)

**File:** `app/Services/LoyaltyPointService.php::redeemForBooking()`

**Kondisi:**
- Program poin aktif (`enabled = true`)
- Minimum `5.000 poin` (`Rp5.000`)
- Maksimum `20%` dari subtotal kamar
- Saldo aktif (*spendable*) harus mencukupi
- Idempotency key: `"redeem:booking:{$booking->id}"`

**Formula:**
```
max_discount = floor(subtotal * max_redemption_percent / 100)
max_points_by_cap = floor(max_discount / 1)
actual_points = min(requested_points, max_points_by_cap)
actual_discount = actual_points * 1
```

**FIFO (First In First Out):**
Poin dari lot dengan `expires_at` terdekat digunakan duluan. Implementasi via `LoyaltyPointAllocation`:
- Setiap redeem/expire/deduksi manual membuat row di `loyalty_point_allocations`
- Lot `remaining_points` dikurangi sesuai alokasi (mencakup lot `Earn`, `Adjustment`, dan `Reversal` yang belum kedaluwarsa)

**Promo tidak dapat digabung dengan poin** dalam satu booking (V1).

---

## Klaim Guest Booking

Saat member mengklaim booking tamu lewat email terverifikasi (`BookingClaimService::claimByEmail()`):
- Jika booking yang diklaim sudah berstatus `Completed` dan berasal dari sumber eligible, sistem otomatis memanggil `LoyaltyPointService::awardForCompletedBooking()` di luar transaksi klaim (idempoten).

---

## Reversal (Pembatalan Redeem)

**File:** `app/Services/LoyaltyPointService.php::reverseRedemptionForBooking()`

Saat booking dibatalkan/expired setelah poin diredeem:
- Cari transaksi `Redeem` untuk booking tersebut
- Buat transaksi `Reversal` (poin positif)
- Kembalikan `remaining_points` ke lot-lot asal via `LoyaltyPointAllocation` (atau buat lot 30 hari jika lot asal sudah kedaluwarsa)
- Idempotency key: `"reversal:redeem:booking:{$booking->id}"`

**Histori tidak dihapus.** Hanya buat transaksi baru untuk reversal.

---

## Expire

**File:** `app/Services/LoyaltyPointService.php::expirePointsForUser()`, `app/Console/Commands/ExpireLoyaltyPointsCommand.php`

- Jalankan harian via scheduler dan secara proaktif saat member membuka Dashboard/Poin atau saat admin meninjau detail/mengurangi poin
- Temukan lot dengan `remaining_points > 0` dan `expires_at <= now()`
- Buat transaksi `Expire` (poin negatif) + alokasi
- Set `remaining_points = 0` pada lot yang expired
- Idempotency key: `"expire:loyalty_transaction:{$lot->id}"`

---

## Adjustment Manual

**File:** `app/Services/LoyaltyPointService.php::adjustPoints()`, `app/Http/Controllers/Admin/LoyaltyController.php`

Admin dapat menyesuaikan saldo poin secara manual:
- Poin positif: poin baru dengan expiry sesuai `expiry_months` (default 18 bulan)
- Poin negatif: otomatis memproses lot kedaluwarsa terlebih dahulu lalu mengurangi lot aktif (`Earn`, `Adjustment`, `Reversal`) secara FIFO tanpa expiry
- Validasi melalui `AdjustLoyaltyPointsRequest` dan tercatat di `AuditLog`

**Route:** `POST /admin/loyalty/{user}/adjust`

---

## Saldo

**File:** `app/Services/LoyaltyPointService.php::getBalance()`, `getSpendableBalance()`

```php
$balance = LoyaltyTransaction::where('user_id', $user->id)->sum('points');
```

**Ledger adalah sumber kebenaran** — bukan `users.loyalty_balance_cache`. Cache hanya untuk display cepat dan di-update setelah setiap mutasi.

---

## Tabel Terkait

| Tabel | Kegunaan |
|---|---|
| `loyalty_transactions` | Ledger semua transaksi poin |
| `loyalty_point_allocations` | Penghubung FIFO debit-kredit |
| `users.loyalty_balance_cache` | Cache display (bukan sumber kebenaran) |
| `settings` (group `loyalty`) | Pengaturan program poin dari Admin Panel |
