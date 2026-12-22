<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\RoomNotAvailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreCheckoutBookingRequest;
use App\Models\Booking;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\BookingAccessService;
use App\Services\BookingService;
use App\Services\LoyaltyPointService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookingService,
        private AvailabilityService $availability,
        private PricingService $pricing,
        private BookingAccessService $accessService,
        private LoyaltyPointService $loyaltyService,
    ) {}

    /**
     * Show checkout form with recheck and quote.
     */
    public function showCheckout(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'exists:room_types,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $roomType = RoomType::with('images')->findOrFail($validated['room_type_id']);
        $checkIn = Carbon::parse($validated['check_in']);
        $checkOut = Carbon::parse($validated['check_out']);

        if ($checkIn->diffInDays($checkOut) > 90) {
            return redirect()->route('home')
                ->with('error', 'Durasi menginap maksimal 90 malam per pemesanan.');
        }

        $guestCount = (int) $validated['guest_count'];

        // Recheck availability
        $availableRooms = $this->availability->findAvailableRooms($roomType->id, $checkIn, $checkOut);

        if ($availableRooms->isEmpty()) {
            return redirect()->route('availability.search', $validated)
                ->with('error', 'Maaf, kamar tidak tersedia lagi untuk tanggal tersebut.');
        }

        $quote = $this->pricing->calculateQuote($roomType, $checkIn, $checkOut);

        // Generate idempotency key for this session
        $idempotencyKey = $request->session()->get('booking_idempotency_key')
            ?: Str::uuid()->toString();
        $request->session()->put('booking_idempotency_key', $idempotencyKey);

        $user = auth()->user();
        $addons = \App\Models\Addon::active()->ordered()->get();
        $loyaltyRules = $this->loyaltyService->getRules();
        $spendablePointBalance = $user
            ? $this->loyaltyService->getSpendableBalance($user)
            : 0;
        $initialEstimatedPoints = $this->loyaltyService->estimateEarnPoints(
            (int) ($quote['eligible_loyalty_amount'] ?? $quote['total_amount'])
        );

        $showPromoListing = (bool) \App\Models\Setting::get('booking', 'show_promo_listing', true);
        $activePromos = collect();

        if ($showPromoListing) {
            $activePromos = \App\Models\Promotion::active()
                ->where('show_in_listing', true)
                ->where(function ($q) {
                    $q->whereNull('usage_quota')
                      ->orWhereRaw("(SELECT COUNT(*) FROM promotion_usages WHERE promotion_usages.promotion_id = promotions.id AND promotion_usages.status IN ('reserved', 'consumed')) < promotions.usage_quota");
                })
                ->orderByDesc('value')
                ->take(6)
                ->get();
        }

        return view('public.booking.checkout', compact(
            'roomType',
            'checkIn',
            'checkOut',
            'guestCount',
            'quote',
            'idempotencyKey',
            'user',
            'addons',
            'activePromos',
            'loyaltyRules',
            'spendablePointBalance',
            'initialEstimatedPoints',
        ));
    }

    /**
     * Validate and calculate discount for a promo code via AJAX.
     */
    public function applyPromo(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'promo_code' => ['required', 'string', 'max:100'],
            'room_type_id' => ['required', 'exists:room_types,id'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
        ]);

        $roomType = RoomType::findOrFail($validated['room_type_id']);
        $checkIn = Carbon::parse($validated['check_in']);
        $checkOut = Carbon::parse($validated['check_out']);

        if ($checkIn->diffInDays($checkOut) > 90) {
            return response()->json([
                'success' => false,
                'message' => 'Durasi menginap maksimal 90 malam.',
            ], 422);
        }

        $user = auth()->user();

        $quote = $this->pricing->calculateQuote($roomType, $checkIn, $checkOut);

        try {
            $result = app(\App\Services\PromotionService::class)->validateForQuote(
                $validated['promo_code'],
                $quote['subtotal'],
                $user
            );

            $promo = $result['promotion'];
            $discount = $result['discount'];

            return response()->json([
                'success' => true,
                'code' => $promo->code,
                'name' => $promo->name,
                'description' => $promo->description,
                'type' => $promo->type->value,
                'value' => $promo->value,
                'discount' => $discount,
                'discount_formatted' => 'Rp' . number_format($discount, 0, ',', '.'),
                'message' => "Promo {$promo->code} berhasil digunakan! Anda hemat Rp" . number_format($discount, 0, ',', '.'),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Store a new booking.
     */
    public function store(StoreCheckoutBookingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->stayDurationNights() > 90) {
            return back()->withInput()->with('error', 'Durasi menginap maksimal 90 malam per pemesanan.');
        }

        try {
            $user = auth()->user();

            if ($user) {
                $result = $this->bookingService->createMemberBooking($validated, $user);
            } else {
                $result = $this->bookingService->createGuestBooking($validated);
            }

            $booking = $result['booking'];
            $rawToken = $result['raw_token'];

            // Preserve raw token in session for duplicate idempotent submits within the same session
            $tokenCacheKey = 'booking_raw_token_' . $booking->booking_code;
            if ($rawToken) {
                $request->session()->put($tokenCacheKey, $rawToken);
            } else {
                $rawToken = (string) $request->session()->get($tokenCacheKey, '');
            }

            // Clear idempotency key from session
            $request->session()->forget('booking_idempotency_key');

            // Grant session access to the booking for confirmation/payment
            $this->accessService->grantCreationAccess($request, $booking);

            // Store token temporarily in session for confirmation page
            if ($rawToken) {
                $request->session()->flash('booking_raw_token', $rawToken);
            }

            return redirect()->route('booking.confirmation', $booking->booking_code);

        } catch (RoomNotAvailableException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Show booking confirmation page.
     * After booking is created, guest is shown a success page with booking details.
     */
    public function confirmation(Request $request, string $bookingCode): View
    {
        $booking = Booking::where('booking_code', $bookingCode)->firstOrFail();

        // Verify access (session grant from just-created or verified)
        if (!$this->accessService->hasAccess($request, $booking)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $rawToken = $request->session()->get('booking_raw_token', '');
        $booking->load(['room.roomType', 'statusHistories', 'nightPrices', 'addons.addon']);

        return view('public.booking.confirmation', compact('booking', 'rawToken'));
    }

    /**
     * Smart "Booking Saya" route.
     * - Guest: show search form
     * - Member: redirect to member bookings
     */
    public function myBooking(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('member.bookings.index');
        }

        return view('public.booking.my-booking');
    }

    /**
     * Show form to verify booking access (legacy route kept for compatibility).
     */
    public function verifyForm(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('member.bookings.index');
        }

        return view('public.booking.my-booking');
    }

    /**
     * Verify and show booking status.
     * Simplified: only booking_code + guest_whatsapp required for guest.
     * Also supports token-based access via query param.
     */
    public function verifyAccess(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'booking_code' => ['required', 'string', 'max:50'],
            'guest_whatsapp' => ['required', 'string', 'max:32'],
        ]);

        $booking = Booking::where('booking_code', trim($validated['booking_code']))->first();

        if (! $booking) {
            return back()
                ->withInput()
                ->with('error', 'Booking tidak ditemukan. Periksa kembali kode booking dan nomor WhatsApp Anda.');
        }

        // Verify via WhatsApp (with normalization)
        $verified = $this->accessService->verifyByWhatsApp($booking, $validated['guest_whatsapp']);

        if ($verified) {
            // Grant session access for subsequent pages (payment, invoice)
            $this->accessService->grantAccess($request, $booking);
            return redirect()->route('booking.guest.detail', $booking->booking_code);
        }

        // Generic error - don't reveal which field was wrong
        return back()
            ->withInput()
            ->with('error', 'Booking tidak ditemukan. Periksa kembali kode booking dan nomor WhatsApp Anda.');
    }

    /**
     * Guest booking detail page (requires session access or token).
     */
    public function guestDetail(Request $request, string $bookingCode): View|RedirectResponse
    {
        $booking = Booking::where('booking_code', $bookingCode)->first();

        if (! $booking) {
            return redirect()->route('booking.my')
                ->with('error', 'Booking tidak ditemukan.');
        }

        // Allow valid temporary signed links from emails (e.g., payment confirmation, check-in reminder)
        if (! $this->accessService->hasAccess($request, $booking) && $request->hasValidSignature()) {
            $this->accessService->grantAccess($request, $booking);
        }

        // Check token-based access from URL query param
        if ($request->has('access') && !$this->accessService->hasAccess($request, $booking)) {
            $tokenVerified = $this->accessService->verifyByToken($booking, $request->query('access'));
            if ($tokenVerified) {
                $this->accessService->grantAccess($request, $booking);
            }
        }

        // Verify access (session grant from verification/creation or token)
        if (!$this->accessService->hasAccess($request, $booking)) {
            return redirect()->route('booking.my')
                ->with('error', 'Anda tidak memiliki akses ke booking ini. Silakan verifikasi terlebih dahulu.');
        }

        $booking->load(['room.roomType', 'statusHistories', 'nightPrices', 'addons.addon']);

        return view('public.booking.detail', compact('booking'));
    }
}
