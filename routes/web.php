<?php

use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\PolicyVersionController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\RoomImageController;
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Public\AvailabilityController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\GalleryController as PublicGalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PaymentController;
use App\Http\Controllers\Public\RoomController as PublicRoomController;
use App\Http\Controllers\Webhook\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/kamar', [PublicRoomController::class, 'index'])->name('rooms.index');
Route::get('/kamar/{slug}', [PublicRoomController::class, 'show'])->name('rooms.show');
Route::get('/tentang', [PageController::class, 'about'])->name('about');
Route::get('/lokasi', [PageController::class, 'location'])->name('location');
Route::get('/kebijakan', [PageController::class, 'policy'])->name('policy');

Route::get('/hubungi', [ContactController::class, 'create'])->name('contact.create');
Route::post('/hubungi', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:3,10');

Route::get('/galeri', [PublicGalleryController::class, 'index'])->name('gallery');
Route::get('/faq', [\App\Http\Controllers\Public\FaqController::class, 'index'])->name('faq');
Route::get('/sekitar', [\App\Http\Controllers\Public\NearbyPlaceController::class, 'index'])->name('nearby-places');

// Dynamic Sitemap XML
Route::get('/sitemap.xml', function () {
    $roomTypes = \App\Models\RoomType::active()->get();
    $now = now()->toAtomString();
    
    $xml = '<?xml version="1.0" encoding="UTF-8"?>';
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    
    $staticUrls = [
        ['url' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
        ['url' => route('rooms.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['url' => route('gallery'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ['url' => route('about'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['url' => route('location'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['url' => route('policy'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ['url' => route('faq'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ['url' => route('nearby-places'), 'priority' => '0.7', 'changefreq' => 'weekly'],
    ];
    
    foreach ($staticUrls as $item) {
        $xml .= '<url><loc>' . htmlspecialchars($item['url']) . '</loc><lastmod>' . $now . '</lastmod><changefreq>' . $item['changefreq'] . '</changefreq><priority>' . $item['priority'] . '</priority></url>';
    }
    
    foreach ($roomTypes as $room) {
        $lastmod = ($room->updated_at ?? now())->toAtomString();
        $xml .= '<url><loc>' . htmlspecialchars(route('rooms.show', $room->slug)) . '</loc><lastmod>' . $lastmod . '</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>';
    }
    
    $xml .= '</urlset>';
    
    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

// Availability & Booking
Route::get('/ketersediaan', [AvailabilityController::class, 'search'])->name('availability.search');
Route::get('/checkout', [BookingController::class, 'showCheckout'])->name('booking.checkout');
Route::post('/checkout/apply-promo', [BookingController::class, 'applyPromo'])->name('booking.apply-promo')->middleware('throttle:30,1');
Route::post('/booking', [BookingController::class, 'store'])->name('booking.store')->middleware('throttle:booking-store');
Route::get('/booking/{bookingCode}/konfirmasi', [BookingController::class, 'confirmation'])->name('booking.confirmation');
Route::get('/cek-booking', [BookingController::class, 'verifyForm'])->name('booking.verify.form');
Route::post('/cek-booking', [BookingController::class, 'verifyAccess'])->name('booking.verify')->middleware('throttle:booking-verify');
Route::get('/booking-saya', [BookingController::class, 'myBooking'])->name('booking.my');
Route::get('/booking/{bookingCode}/detail', [BookingController::class, 'guestDetail'])->name('booking.guest.detail')->middleware('throttle:guest-booking-access');

// Payment
Route::get('/booking/{bookingCode}/bayar', [PaymentController::class, 'pay'])->name('booking.pay')->middleware('throttle:payment-initiate');
if (! app()->isProduction() && ! config('midtrans.is_production')) {
    Route::post('/booking/{bookingCode}/simulate-payment', [PaymentController::class, 'simulate'])->name('booking.simulate-payment');
}
Route::get('/booking/{bookingCode}/selesai', [PaymentController::class, 'finish'])->name('booking.finish');

// Invoice
Route::get('/booking/{bookingCode}/invoice', [\App\Http\Controllers\Public\InvoiceController::class, 'download'])->name('booking.invoice')->middleware('throttle:guest-booking-access');

// One-click unsubscribe from non-essential booking emails (reminders & review requests)
Route::match(['get', 'post'], '/email/berhenti/{bookingCode}', [\App\Http\Controllers\Public\EmailPreferenceController::class, 'unsubscribe'])
    ->name('email.unsubscribe')
    ->middleware(['signed', 'throttle:20,1'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Google OAuth
Route::get('/auth/google', [\App\Http\Controllers\Auth\GoogleController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\GoogleController::class, 'callback'])->name('auth.google.callback');

// Webhook (no CSRF)
Route::post('/webhook/midtrans', [MidtransWebhookController::class, 'handle'])
    ->name('webhook.midtrans')
    ->middleware('throttle:60,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

/*
|--------------------------------------------------------------------------
| Member Routes (authenticated + verified)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->prefix('member')->name('member.')->group(function () {
    Route::get('/dashboard', [MemberDashboardController::class, 'index'])->middleware('member.tab')->name('dashboard');
    Route::get('/bookings', [\App\Http\Controllers\Member\BookingController::class, 'index'])->middleware('member.tab')->name('bookings.index');
    Route::get('/bookings/{booking}', [\App\Http\Controllers\Member\BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/calendar', [\App\Http\Controllers\Member\BookingController::class, 'calendar'])->name('bookings.calendar');
    Route::patch('/bookings/{booking}/cancel', [\App\Http\Controllers\Member\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/profile', [\App\Http\Controllers\Member\ProfileController::class, 'edit'])->middleware('member.tab')->name('profile.edit');
    Route::get('/profile/personal', [\App\Http\Controllers\Member\ProfileController::class, 'personal'])->name('profile.personal');
    Route::get('/profile/whatsapp', [\App\Http\Controllers\Member\ProfileController::class, 'whatsapp'])->name('profile.whatsapp');
    Route::get('/profile/security', [\App\Http\Controllers\Member\ProfileController::class, 'security'])->name('profile.security');
    Route::get('/profile/notifications', [\App\Http\Controllers\Member\ProfileController::class, 'notifications'])->name('profile.notifications');
    Route::put('/profile/notifications', [\App\Http\Controllers\Member\ProfileController::class, 'updateNotifications'])->name('profile.notifications.update');
    Route::put('/profile', [\App\Http\Controllers\Member\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/whatsapp', [\App\Http\Controllers\Member\ProfileController::class, 'updateWhatsapp'])->name('profile.update-whatsapp');
    Route::put('/profile/security/password', [\App\Http\Controllers\Member\ProfileController::class, 'setPassword'])
        ->name('profile.password.set')
        ->middleware('throttle:6,1');
    Route::get('/claim', [\App\Http\Controllers\Member\ClaimController::class, 'index'])->name('claim.index');
    Route::post('/claim/{booking}', [\App\Http\Controllers\Member\ClaimController::class, 'claim'])->name('claim.claim')->middleware('throttle:member-claim');
    Route::get('/points', [\App\Http\Controllers\Member\PointController::class, 'index'])->middleware('member.tab')->name('points.index');
    
    // Reviews
    Route::get('/reviews/create/{booking}', [\App\Http\Controllers\Member\ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/reviews', [\App\Http\Controllers\Member\ReviewController::class, 'store'])->name('reviews.store')->middleware('throttle:5,60');

    // Booking Changes
    Route::get('/bookings/{booking}/change', [\App\Http\Controllers\Member\BookingChangeRequestController::class, 'create'])->name('booking-changes.create');
    Route::post('/bookings/{booking}/change', [\App\Http\Controllers\Member\BookingChangeRequestController::class, 'store'])->name('booking-changes.store');
    Route::post('/bookings/{booking}/calculate-change', [\App\Http\Controllers\Member\BookingChangeRequestController::class, 'calculateChange'])->name('booking-changes.calculate');
    Route::patch('/booking-changes/{bookingChangeRequest}/cancel', [\App\Http\Controllers\Member\BookingChangeRequestController::class, 'cancelPending'])->name('booking-changes.cancel');
    
    // Booking Cancellations
    Route::get('/bookings/{booking}/cancel-request', [\App\Http\Controllers\Member\BookingChangeRequestController::class, 'createCancel'])->name('booking-cancellations.create');
    Route::post('/bookings/{booking}/cancel-request', [\App\Http\Controllers\Member\BookingChangeRequestController::class, 'storeCancel'])->name('booking-cancellations.store');
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    // Guest admin routes
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'login'])->middleware('throttle:admin-login');
    });

    // Authenticated admin routes
    Route::middleware(['auth:admin', 'admin.idle'])->group(function () {
        Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');

        // 2FA Setup & Challenge (accessible before 2FA is verified)
        Route::get('/two-factor/setup', [\App\Http\Controllers\Admin\Auth\TwoFactorController::class, 'showSetup'])->name('two-factor.setup');
        Route::post('/two-factor/setup', [\App\Http\Controllers\Admin\Auth\TwoFactorController::class, 'confirmSetup'])
            ->middleware('throttle:admin-2fa')
            ->name('two-factor.confirm');
        Route::get('/two-factor/recovery-codes', [\App\Http\Controllers\Admin\Auth\TwoFactorController::class, 'showRecoveryCodes'])->name('two-factor.recovery-codes');
        Route::get('/two-factor/challenge', [\App\Http\Controllers\Admin\Auth\TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
        Route::post('/two-factor/challenge', [\App\Http\Controllers\Admin\Auth\TwoFactorController::class, 'verifyChallenge'])
            ->middleware('throttle:admin-2fa')
            ->name('two-factor.verify');
    });

    // Fully verified admin routes (requires 2FA when enabled)
    Route::middleware(['auth:admin', 'admin.idle', 'admin.2fa'])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Account Security
        Route::get('/security', [\App\Http\Controllers\Admin\SecurityController::class, 'index'])->name('security.index');
        Route::put('/security/password', [\App\Http\Controllers\Admin\SecurityController::class, 'updatePassword'])->name('security.password');
        Route::post('/security/recovery-codes', [\App\Http\Controllers\Admin\SecurityController::class, 'regenerateRecoveryCodes'])->name('security.recovery-codes');

        // AJAX Upload
        Route::post('/upload/image', [\App\Http\Controllers\Admin\AdminUploadController::class, 'store'])->name('upload.image');

        // Room Types
        Route::resource('room-types', RoomTypeController::class)->except(['show', 'destroy']);
        Route::patch('room-types/{room_type}/toggle', [RoomTypeController::class, 'toggleActive'])->name('room-types.toggle');

        // Room Images
        Route::post('room-types/{room_type}/images', [RoomImageController::class, 'store'])->name('room-images.store');
        Route::patch('room-images/{image}/cover', [RoomImageController::class, 'setCover'])->name('room-images.cover');
        Route::delete('room-images/{image}', [RoomImageController::class, 'destroy'])->name('room-images.destroy');

        // Rooms
        Route::resource('rooms', AdminRoomController::class)->except(['show', 'destroy']);
        Route::patch('rooms/{room}/toggle', [AdminRoomController::class, 'toggleActive'])->name('rooms.toggle');

        // Facilities
        Route::resource('facilities', FacilityController::class)->except(['show']);

        // Settings
        Route::get('settings/{group}', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings/{group}', [SettingsController::class, 'update'])->name('settings.update');

        // Email Logs, Resend, Test & Preview
        Route::get('email-logs', [\App\Http\Controllers\Admin\EmailLogController::class, 'index'])->name('email-logs.index');
        Route::post('email-logs/{emailLog}/resend', [\App\Http\Controllers\Admin\EmailLogController::class, 'resend'])->name('email-logs.resend');
        Route::post('email-logs/send-test', [\App\Http\Controllers\Admin\EmailLogController::class, 'sendTest'])->name('email-logs.send-test')->middleware('throttle:5,5');
        Route::get('email-logs/preview/{type}', [\App\Http\Controllers\Admin\EmailLogController::class, 'preview'])->name('email-logs.preview');

        // Policy Versions
        Route::resource('policies', PolicyVersionController::class)->except(['destroy']);
        Route::patch('policies/{policy}/publish', [PolicyVersionController::class, 'publish'])->name('policies.publish');

        // Gallery
        Route::get('galleries', [AdminGalleryController::class, 'index'])->name('galleries.index');
        Route::post('galleries', [AdminGalleryController::class, 'store'])->name('galleries.store');
        Route::patch('galleries/{gallery}', [AdminGalleryController::class, 'update'])->name('galleries.update');
        Route::match(['post', 'patch'], 'galleries/{gallery}/replace', [AdminGalleryController::class, 'replaceImage'])->name('galleries.replace');
        Route::patch('galleries/{gallery}/toggle', [AdminGalleryController::class, 'toggleActive'])->name('galleries.toggle');
        Route::post('galleries/reorder', [AdminGalleryController::class, 'reorder'])->name('galleries.reorder');
        Route::delete('galleries/{gallery}', [AdminGalleryController::class, 'destroy'])->name('galleries.destroy');

        Route::resource('rate-overrides', \App\Http\Controllers\Admin\RateOverrideController::class)
            ->only(['index', 'store', 'destroy']);

        // Calendar
        Route::get('calendar', [\App\Http\Controllers\Admin\CalendarController::class, 'index'])->name('calendar.index');
        Route::get('calendar/data', [\App\Http\Controllers\Admin\CalendarController::class, 'data'])->name('calendar.data');

        // Bookings
        Route::get('bookings/export', [\App\Http\Controllers\Admin\BookingController::class, 'export'])->name('bookings.export');
        Route::get('bookings', [\App\Http\Controllers\Admin\BookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/create', [\App\Http\Controllers\Admin\BookingController::class, 'create'])->name('bookings.create');
        Route::post('bookings', [\App\Http\Controllers\Admin\BookingController::class, 'store'])->name('bookings.store');
        Route::get('bookings/{booking}', [\App\Http\Controllers\Admin\BookingController::class, 'show'])->name('bookings.show');
        Route::patch('bookings/{booking}/cancel', [\App\Http\Controllers\Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::patch('bookings/{booking}/check-in', [\App\Http\Controllers\Admin\BookingController::class, 'checkIn'])->name('bookings.check-in');
        Route::patch('bookings/{booking}/check-out', [\App\Http\Controllers\Admin\BookingController::class, 'checkOut'])->name('bookings.check-out');
        Route::patch('bookings/{booking}/complete', [\App\Http\Controllers\Admin\BookingController::class, 'complete'])->name('bookings.complete');
        Route::patch('bookings/{booking}/no-show', [\App\Http\Controllers\Admin\BookingController::class, 'noShow'])->name('bookings.no-show');

        // Booking Change Requests
        Route::get('booking-changes', [\App\Http\Controllers\Admin\BookingChangeRequestController::class, 'index'])->name('booking-changes.index');
        Route::get('booking-changes/{bookingChangeRequest}', [\App\Http\Controllers\Admin\BookingChangeRequestController::class, 'show'])->name('booking-changes.show');
        Route::post('booking-changes/{bookingChangeRequest}/approve', [\App\Http\Controllers\Admin\BookingChangeRequestController::class, 'approve'])->name('booking-changes.approve');
        Route::post('booking-changes/{bookingChangeRequest}/reject', [\App\Http\Controllers\Admin\BookingChangeRequestController::class, 'reject'])->name('booking-changes.reject');

        // Room Blocks
        Route::get('room-blocks', [\App\Http\Controllers\Admin\RoomBlockController::class, 'index'])->name('room-blocks.index');
        Route::get('room-blocks/create', [\App\Http\Controllers\Admin\RoomBlockController::class, 'create'])->name('room-blocks.create');
        Route::post('room-blocks', [\App\Http\Controllers\Admin\RoomBlockController::class, 'store'])->name('room-blocks.store');
        Route::delete('room-blocks/{roomBlock}', [\App\Http\Controllers\Admin\RoomBlockController::class, 'destroy'])->name('room-blocks.destroy');

        // Loyalty
        Route::get('loyalty', [\App\Http\Controllers\Admin\LoyaltyController::class, 'index'])->name('loyalty.index');
        Route::get('loyalty/{user}', [\App\Http\Controllers\Admin\LoyaltyController::class, 'show'])->name('loyalty.show');
        Route::post('loyalty/{user}/adjust', [\App\Http\Controllers\Admin\LoyaltyController::class, 'adjust'])->name('loyalty.adjust');

        // Promotions
        Route::post('promotions/toggle-checkout-listing', [\App\Http\Controllers\Admin\PromotionController::class, 'toggleCheckoutListing'])->name('promotions.toggle-checkout-listing');
        Route::resource('promotions', \App\Http\Controllers\Admin\PromotionController::class)->except(['show']);

        // Addons
        Route::resource('addons', \App\Http\Controllers\Admin\AddonController::class)->except(['show']);

        // Refunds
        Route::get('bookings/{booking}/refund', [\App\Http\Controllers\Admin\RefundController::class, 'create'])->name('refunds.create');
        Route::post('bookings/{booking}/refund', [\App\Http\Controllers\Admin\RefundController::class, 'store'])->name('refunds.store');

        // Expenses
        Route::resource('expenses', \App\Http\Controllers\Admin\ExpenseController::class)->except(['show']);

        // Reports
        Route::get('reports/revenue/export', [\App\Http\Controllers\Admin\ReportController::class, 'exportRevenue'])->name('reports.revenue.export');
        Route::get('reports/revenue', [\App\Http\Controllers\Admin\ReportController::class, 'revenue'])->name('reports.revenue');
        Route::get('reports/occupancy/export', [\App\Http\Controllers\Admin\ReportController::class, 'exportOccupancy'])->name('reports.occupancy.export');
        Route::get('reports/occupancy', [\App\Http\Controllers\Admin\ReportController::class, 'occupancy'])->name('reports.occupancy');
        Route::get('reports/profit', [\App\Http\Controllers\Admin\ReportController::class, 'profit'])->name('reports.profit');
        Route::get('reports/sources', [\App\Http\Controllers\Admin\ReportController::class, 'sources'])->name('reports.sources');

        // Reviews
        Route::get('reviews', [\App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}/publish', [\App\Http\Controllers\Admin\ReviewController::class, 'publish'])->name('reviews.publish');
        Route::post('reviews/{review}/reply', [\App\Http\Controllers\Admin\ReviewController::class, 'reply'])->name('reviews.reply');

        // FAQs
        Route::resource('faqs', \App\Http\Controllers\Admin\FaqController::class)->except(['show']);

        // Contact Messages
        Route::get('contact-messages', [\App\Http\Controllers\Admin\ContactMessageController::class, 'index'])->name('contact-messages.index');
        Route::get('contact-messages/{contactMessage}', [\App\Http\Controllers\Admin\ContactMessageController::class, 'show'])->name('contact-messages.show');
        Route::patch('contact-messages/{contactMessage}/mark-read', [\App\Http\Controllers\Admin\ContactMessageController::class, 'markRead'])->name('contact-messages.mark-read');
        Route::delete('contact-messages/{contactMessage}', [\App\Http\Controllers\Admin\ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');

        // Nearby Places
        Route::resource('nearby-places', \App\Http\Controllers\Admin\NearbyPlaceController::class);
    });
});
