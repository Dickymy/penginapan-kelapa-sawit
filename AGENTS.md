# AGENTS.md — Penginapan Kelapa Sawit

Workspace rules tunggal untuk AI coding agent pada proyek **Penginapan Kelapa Sawit** (Kota Bangun, Kalimantan Timur, Indonesia).  
Seluruh aturan produk, arsitektur, bisnis, keamanan, konvensi kode, dan workflow dikonsolidasikan di file ini.

---

## 1. Gambaran Produk & Stack Teknologi

Sistem web full-stack produksi: **Website Publik + Booking Engine + Payment (Midtrans Snap) + Member Area + Loyalty Point + Admin Panel**.

- **Bahasa UI:** Bahasa Indonesia (`APP_LOCALE=id`, `APP_FAKER_LOCALE=id_ID`)
- **Timezone bisnis:** `Asia/Makassar` (WITA, UTC+8)
- **Mata uang:** IDR — disimpan sebagai integer `BIGINT UNSIGNED` (tanpa desimal/float)
- **Data bisnis:** Jangan mengarang data properti (harga, alamat, kebijakan, jam operasional) yang belum dikonfirmasi; gunakan setting admin atau placeholder yang jelas.

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 12.x, PHP 8.2.x (jangan upgrade ke Laravel 13 yang butuh PHP 8.3), MySQL 8.0 (InnoDB) |
| Frontend | Blade + Tailwind CSS v4 (mobile-first) + Alpine.js v3 + Vite 6 |
| Auth | Laravel Fortify (guard `web` → `users`), guard terpisah `admin` → `admins`, Google OAuth (Socialite) |
| Payment | `midtrans/midtrans-php` (Snap, default sandbox `is_production=false`) |
| PDF & Gambar | `barryvdh/laravel-dompdf`, `intervention/image` v3, Storage Local + S3 |
| Queue & Test | `QUEUE_CONNECTION=database`, PHPUnit 11 |

**TIDAK DIGUNAKAN (jangan ditambahkan kecuali diminta eksplisit):** React, Vue, Inertia, Livewire, SPA, Laravel Policy (`app/Policies/`), `app/Jobs/`, Spatie Permission, atau package duplikat/tidak terawat.

---

## 2. Tiga Peran & Otorisasi

| Peran | Guard | Tabel | Akses |
|---|---|---|---|
| **Guest** | — | — | Publik, cari kamar, booking tanpa login, cek booking via token/verifikasi, bayar |
| **Member** | `web` | `users` | + dashboard, profil (autofill checkout), histori, invoice, poin loyalitas, klaim guest booking, ulasan, ajukan ubah booking |
| **Admin** | `admin` | `admins` | + manajemen penuh properti, reservasi, kalender, promo, addon, pengeluaran, refund, poin, konten, laporan |

**Aturan Otorisasi:**
- Guard `admin` sepenuhnya terpisah dari `web` (session, route, tabel terpisah).
- **Tidak ada Laravel Policy.** Gunakan middleware (`auth`, `auth:admin`, `verified`, `guest:admin`) + inline ownership check di controller/Form Request/service (mis. `BookingAccessService`). Jangan buat Policy baru kecuali diminta eksplisit.
- Webhook Midtrans tanpa session/CSRF — diverifikasi lewat signature SHA-512.

---

## 3. Arsitektur & Struktur Codebase

### Prinsip Controller Tipis
Controller hanya boleh: terima request → validasi via **Form Request** → cek otorisasi → panggil **Service** → return view/redirect/response.  
**Dilarang** menaruh query overlap, kalkulasi harga, logika loyalty/promo, mapping Midtrans, atau DB transaction panjang di controller.

### Folder & Komponen Kunci
- `app/Services/` (12 domain service — satu service = satu domain):
  - `AvailabilityService` — cek ketersediaan kamar & overlap
  - `BookingService` — buat booking (guest/member/manual) & expire pending
  - `PricingService` — kalkulasi harga per malam, rate override, promo, poin
  - `MidtransPaymentService` — Snap token, webhook, rekonsiliasi
  - `LoyaltyPointService` — earn, redeem, reverse, expire poin (FIFO)
  - `PromotionService` — validasi promo, reserve/consume/release quota
  - `BookingAccessService` — akses token guest tanpa login
  - `BookingClaimService` — member klaim guest booking via email terverifikasi
  - `BookingChangeService` — preview & proses perubahan booking
  - `InvoiceService` — nomor & PDF invoice
  - `DocumentSequenceService` — sequence unik `BKG-YYYYMM-XXXX` & `INV-YYYYMM-XXXX`
  - `ImageUploadService` — upload & resize gambar (thumb/medium/large)
- `app/Enums/` (8 backed string enums — jangan pakai magic string):
  `BookingSource`, `BookingStatus`, `LoyaltyTransactionType`, `PaymentStatus`, `PromotionType`, `PromotionUsageStatus`, `RefundStatus`, `RoomStatus`
- `app/Events/` & `app/Listeners/`: `BookingCreated`, `PaymentConfirmed`, `BookingCancelled` → masing-masing ke listener email (`SendBookingConfirmationListener`, `SendPaymentSuccessListener`, `SendBookingCancelledListener`).
- `app/Mail/` (9 Mailable, semua `implements ShouldQueue`): konfirmasi, sukses bayar, reminder check-in, post-checkout, batal, ubah booking (request & result), auto-reply kontak, notifikasi review baru. Layout bersama: `resources/views/mail/layout.blade.php`.
- `app/Http/Requests/`: semua validasi input wajib memakai Form Request (jangan validasi inline di controller untuk kode baru).
- `app/Support/`: `Phone\PhoneNormalizer::normalize()` (ke format `628xxx`), `WhatsApp::url()`, `ArrivalTimeSlots::generate()`.
- `routes/web.php`: satu file untuk seluruh route (public, member `/member`, admin `/admin`, webhook `/webhook/midtrans`).
- `resources/views/layouts/`: `layouts.public`, `layouts.member`, `layouts.admin`.
- `resources/views/components/`: `alert`, `badge`, `button`, `confirm-modal`, `empty-state`, `form-error`, `hero-background`, `image-uploader`, `lazy-image`, `loading-button`, `password-input`, `star-rating`, `status-badge`, `toast`, `whatsapp-link`.
- `config/`: `booking.php` (`hold_minutes=30`, `check_in_time=''` (fleksibel), `check_out_time=13:00`, `earliest_arrival_time=06:00`, `eligible_sources=['website','whatsapp','walk_in']`), `loyalty.php` (`enabled=true`, `earn_rate_percent=5`, `point_value=1` permanen, `min_redeem=5000`, `max_redemption_percent=20`, `expiry_months=18`, dapat dikelola lewat Admin Settings grup `loyalty`), `midtrans.php`. Semua configurable via `.env` / Settings non-secret, jangan hardcode.

---

## 4. Aturan Bisnis Inti

### Booking, Overlap & Snapshot
- Guest tidak wajib login. Satu booking = satu kamar fisik untuk satu interval menginap.
- Tanggal menginap pakai tipe `DATE` dengan interval **half-open `[check_in, check_out)`** (`check_out` tidak termasuk).
- Rumus overlap (berlaku untuk booking & `room_blocks`):
  ```sql
  existing.check_in < new.check_out AND existing.check_out > new.check_in
  ```
- Status booking yang memblokir kamar: `confirmed`, `checked_in`, dan `pending_payment` yang belum expired.
- Harga & detail kamar disimpan sebagai **snapshot** pada booking (`booking_night_prices`, `booking_addons`, kolom `*_snapshot`). Perubahan harga tipe kamar di masa depan **tidak boleh** mengubah booking lama atau invoice lama.
- `total_amount = max(0, subtotal - promotion_discount - points_discount)` (ditambah add-on sesuai `PricingService`).
- Promo dan poin **tidak bisa digabung** dalam satu booking (V1).

### Hold, Payment & Status Transition
- Booking website dimulai dengan `pending_payment`, `payment_expires_at = now() + 30 menit` (waktu server; countdown UI hanya tampilan).
- **Status booking ≠ status payment** — keduanya entitas terpisah.
- Transisi `BookingStatus`:
  - `pending_payment → confirmed → checked_in → checked_out → completed`
  - Terminal (tidak bisa transisi lagi): `completed`, `cancelled`, `expired`, `no_show`
  - Validasi transisi selalu melalui enum (`$booking->status->canTransitionTo(...)`); transisi tidak valid lempar `InvalidStatusTransitionException`.
  - **Jangan buat endpoint `update status` generik.** Gunakan method aksi spesifik di service (`confirm`, `expire`, `cancel`, `checkIn`, dll.) dan tulis `BookingStatusHistory` di dalam transaction yang sama.
- Pembayaran terlambat setelah booking expired: tetap catat payment `paid`, set `needs_attention = true`, biarkan admin memutuskan resolusi.

### Loyalty, Promotion, Claim & Invoice
- **Loyalty Earn:** hanya setelah status `completed`, hanya source eligible (`website`, `whatsapp`, `walk_in`; OTA tidak eligible), rumus `floor(eligible_loyalty_amount * earn_rate_percent / 100)` (default 5%, 1 poin = Rp1), idempotency key `"earn:booking:{$booking->id}"`.
- **Loyalty Redeem:** min 5.000 poin (`Rp5.000`), 1 poin = Rp1 (`1.000 poin = Rp1.000`), maks 20% subtotal kamar, FIFO (lot dengan `expires_at` terdekat duluan), expired 18 bulan.
- **Loyalty Ledger:** `loyalty_transactions` adalah sumber kebenaran saldo (`users.loyalty_balance_cache` hanya cache display). Pembatalan menggunakan transaksi **reversal**, jangan hapus histori.
- **Promotion:** validasi penuh di backend (kode, periode, minimum, quota, limit per user). Quota dilindungi transaction + row lock. Siklus: `reserved` (saat booking) → `consumed` (saat paid) atau `released` (saat cancel/expired).
- **Claim Guest Booking:** hanya via email terverifikasi yang cocok dengan email snapshot booking (token sekali pakai disimpan sebagai hash & ber-expiry). Tidak boleh klaim berdasarkan nama atau WhatsApp saja.
- **Invoice:** berbasis snapshot booking, nomor unik `INV-YYYYMM-XXXX`, otorisasi ketat (member miliknya, guest via token/verifikasi, admin semua).

---

## 5. Aturan Keamanan & Integritas Kritis (JANGAN DILANGGAR)

1. **Harga selalu dihitung di server.** `PricingService::calculateQuote()` wajib dipanggil ulang saat `createBooking()` — jangan pernah percaya nominal/diskon dari frontend.
2. **Webhook Midtrans adalah satu-satunya sumber kebenaran pembayaran.** Callback JS Snap bukan bukti bayar.
3. **Verifikasi webhook wajib lengkap:** cek signature SHA-512 (`order_id + status_code + gross_amount + server_key`), cek `gross_amount === total_amount` (integer), dan idempotent via `PaymentWebhookEvent.deduplication_key` (duplicate webhook return HTTP 2xx tanpa side effect ganda, jangan 500).
4. **Anti-double-booking (5 lapis — jangan ubah alur `BookingService::createBooking()`):**
   Search → Checkout recheck → `DB::transaction()` + `Room::lockForUpdate()` + `AvailabilityService::assertRoomAvailableForBooking()` → Idempotency key → Unique constraint.
5. **Locking aman:** lock row kamar saat booking, lock user/lot saat mutasi loyalty, lock promotion saat reserve quota. **Jangan menahan DB lock sambil menunggu external API call (Midtrans).**
6. **Event & Email di luar transaction:** dispatch event dengan `DB::afterCommit()` atau setelah blok `DB::transaction()` selesai agar email tidak terkirim saat rollback. Semua Mailable wajib `implements ShouldQueue` dan idempoten via kolom `*_email_sent_at` di `bookings` (skip aman jika `guest_email` null).
7. **Tidak ada hard-delete** untuk data finansial (`bookings`, `payments`, `loyalty_transactions`).
8. **Jangan ekspos ID sekuensial** untuk akses booking publik — gunakan booking code + token/verifikasi.
9. **Secret hanya di `.env`:** jangan hardcode, jangan simpan di tabel `settings`, jangan kirim Server Key ke browser, jangan log secret/raw token/password, jangan commit `.env`.
10. **Aksi destruktif dilarang tanpa izin eksplisit user:** jangan jalankan `migrate:fresh`, `migrate:rollback` di production, hapus file yang masih dipakai, push Git, deploy, atau proses refund otomatis.

---

## 6. Konvensi Kode & Tampilan

- **Naming:** Controller (`PascalCaseController`), Model (`PascalCase` singular), Service (`PascalCaseService`), Request (`PascalCaseRequest`), Enum (`PascalCase`), View & Route (`kebab-case` folder, `dot.notation` name), Tabel (`snake_case` plural), Kolom & Config (`snake_case`).
- **Format Rupiah:** `'Rp' . number_format($amount, 0, ',', '.')` atau accessor `formatted_total` / `formatted_base_price` (contoh: `Rp150.000`).
- **Format Tanggal (Carbon):** `$date->format('d M Y')` dan `$datetime->format('d M Y, H:i') . ' WITA'`.
- **Database:** Semua migration baru wajib punya `down()` yang benar-benar reversible.
- **UI:** Selalu `@extends` layout yang sesuai (`layouts.public`, `layouts.member`, `layouts.admin`), gunakan komponen Blade existing di `resources/views/components/`, dan jaga konsistensi palet warna & responsivitas mobile-first Tailwind CSS v4.

---

## 7. Workflow Pengerjaan & Verifikasi

Setiap mengerjakan fitur atau perbaikan:

1. **Baca source code terkait terlebih dahulu** — jangan menebak nama method, relasi, atau skema tabel. Cari pola serupa yang sudah ada (mis. `Admin\FaqController` untuk CRUD admin).
2. **Catat baseline test** sebelum mengubah kode: jalankan `php artisan test` dan pastikan tidak ada regresi.
3. **Satu fitur/task fokus per langkah** — jangan campur refactor besar dengan fitur baru dan jangan mengubah aturan bisnis secara diam-diam.
4. **Standar fitur baru:** migration reversible (`down()` diuji rollback), Model + relasi + Factory, Form Request, thin Controller + Service, View konsisten, dan Test PHPUnit (minimal happy path, validation failure, authorization failure; test locking kritis gunakan MySQL bukan SQLite).
5. **Verifikasi akhir sebelum selesai:**
   - Jalankan `php artisan test` (semua test lama & baru wajib PASS)
   - Cek status migration & route jika ada perubahan (`php artisan route:list`)
   - Jalankan build frontend (`npm run build`) jika mengubah Blade/CSS/JS
   - Ringkas file yang berubah beserta risiko/catatan jika ada.

### Dokumentasi Teknis Lanjutan (Baca Sesuai Kebutuhan)
Detail skema, daftar route, model, dan spesifikasi lanjutan tetap tersedia di folder `docs/`:
- `docs/implementation_plan_v3_final.md` — roadmap penyempurnaan bertahap
- `docs/mobile-responsive-usability.md` — spesifikasi perbaikan mobile UX & responsivitas
- `docs/overview.md`, `docs/architecture.md`, `docs/database.md`, `docs/models.md`, `docs/services.md`, `docs/controllers.md`, `docs/routes.md`, `docs/enums.md`, `docs/events-listeners-mail.md`, `docs/views.md`, `docs/commands.md`
- `docs/features/` — `booking-flow.md`, `payment.md`, `loyalty.md`, `promotion.md`
