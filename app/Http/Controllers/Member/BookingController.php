<?php

namespace App\Http\Controllers\Member;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Concerns\RendersMemberTab;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Setting;
use App\Services\BookingChangeService;
use App\Services\BookingClaimService;
use App\Services\BookingService;
use App\Services\LoyaltyPointService;
use App\Support\BookingCalendarIcs;
use App\Support\WhatsApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BookingController extends Controller
{
    use RendersMemberTab;

    public function __construct(
        private readonly BookingService $bookingService,
        private readonly BookingClaimService $claimService,
        private readonly LoyaltyPointService $loyaltyService,
        private readonly BookingChangeService $bookingChangeService,
    ) {}
    public function index(Request $request): View|JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $user = auth()->user();
        $tab = $request->query('tab', 'active');
        if (! in_array($tab, ['active', 'completed', 'cancelled'], true)) {
            $tab = 'active';
        }

        $search = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        // Proactively expire pending bookings and auto-complete ended stays
        // before counting tabs or paginating so counts and lists stay accurate.
        $this->bookingService->expireOverduePendingBookingsForUser($user->id);
        $this->bookingService->autoCompleteEndedBookingsForUser($user->id);

        $rawCounts = \Illuminate\Support\Facades\DB::table('bookings')
            ->where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tabCounts = [
            'active' => (int) ($rawCounts['pending_payment'] ?? 0)
                + (int) ($rawCounts['confirmed'] ?? 0)
                + (int) ($rawCounts['checked_in'] ?? 0),
            'completed' => (int) ($rawCounts['completed'] ?? 0)
                + (int) ($rawCounts['checked_out'] ?? 0),
            'cancelled' => (int) ($rawCounts['cancelled'] ?? 0)
                + (int) ($rawCounts['expired'] ?? 0)
                + (int) ($rawCounts['no_show'] ?? 0),
        ];

        $statuses = match ($tab) {
            'completed' => ['completed', 'checked_out'],
            'cancelled' => ['cancelled', 'expired', 'no_show'],
            default => ['pending_payment', 'confirmed', 'checked_in'],
        };

        $query = Booking::with('room.roomType.images')
            ->withExists([
                'changeRequests as has_pending_change_request' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->where('user_id', $user->id)
            ->whereIn('status', $statuses);

        if ($tab === 'active') {
            $todayDate = today()->format('Y-m-d');
            $query->orderByRaw(
                "CASE
                    WHEN status = 'pending_payment' THEN 1
                    WHEN status = 'checked_in' THEN 2
                    WHEN status = 'confirmed' AND check_in >= ? THEN 3
                    ELSE 4
                END",
                [$todayDate]
            )
                ->orderByRaw(
                    "CASE WHEN status = 'confirmed' AND check_in < ? THEN check_in END DESC",
                    [$todayDate]
                )
                ->orderBy('check_in', 'asc')
                ->orderByDesc('created_at');
        } else {
            $query->latest();
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $escaped . '%';

            $query->where(function ($q) use ($like) {
                $q->where('booking_code', 'like', $like)
                    ->orWhere('room_type_name_snapshot', 'like', $like)
                    ->orWhere('room_name_snapshot', 'like', $like);
            });
        }

        $bookings = $query->paginate(6)->withQueryString();
        $showSearch = ($tabCounts[$tab] ?? 0) > 5 || $search !== '';

        if ($this->isSubtabRequest($request)) {
            return $this->renderMemberSubtab(
                request: $request,
                tab: 'bookings',
                subtab: $tab,
                title: 'Booking Saya',
                partialView: 'member.partials.bookings-list',
                data: compact('bookings', 'tab', 'tabCounts', 'search', 'showSearch'),
                counts: $tabCounts,
            );
        }

        $claimableCount = $this->claimService->countClaimableBookings($user);

        return $this->renderMemberTab(
            request: $request,
            tab: 'bookings',
            title: 'Booking Saya',
            fullView: 'member.bookings.index',
            partialView: 'member.tabs.bookings',
            data: compact(
                'bookings',
                'tab',
                'tabCounts',
                'search',
                'showSearch',
                'claimableCount',
            ),
        );
    }

    public function show(Booking $booking): View
    {
        if ($booking->user_id !== auth()->id()) {
            abort(403);
        }

        $booking->load([
            'room.roomType',
            'statusHistories' => fn ($q) => $q->orderBy('created_at')->orderBy('id'),
            'addons.addon',
            'nightPrices',
            'changeRequests' => fn ($q) => $q->latest('created_at')->latest('id'),
            'review',
            'payments',
        ]);

        $earnedPoints = $this->loyaltyService->getEarnedPointsForBooking($booking);
        $estimatedEarnPoints = $earnedPoints > 0 ? 0 : $this->loyaltyService->estimateForBooking($booking);

        $hasSettledPayment = $booking->payments->contains(fn ($p) => $p->status === PaymentStatus::Paid);
        $pendingPayment = $booking->payments
            ->filter(fn ($p) => in_array($p->status, [PaymentStatus::Unpaid, PaymentStatus::Pending], true))
            ->sortByDesc('attempt_no')
            ->first();

        $isDifferencePayment = $booking->status === BookingStatus::PendingPayment
            && $hasSettledPayment
            && $pendingPayment !== null;

        $payableAmount = $isDifferencePayment
            ? (int) $pendingPayment->gross_amount
            : (int) $booking->total_amount;

        $canWriteReview = in_array($booking->status, [BookingStatus::CheckedOut, BookingStatus::Completed], true)
            && $booking->review === null;

        $canAddToCalendar = in_array($booking->status, [
            BookingStatus::Confirmed,
            BookingStatus::CheckedIn,
        ], true) && $booking->check_out->startOfDay()->gte(today());

        $changeEligibility = $this->bookingChangeService->eligibility($booking);
        $canRequestChange = $changeEligibility['can_change'];
        $canRequestCancel = $changeEligibility['can_cancel'];

        $propertyWa = trim((string) Setting::get('contact', 'whatsapp', ''));
        $helpWhatsappUrl = WhatsApp::url(
            $propertyWa,
            sprintf(
                'Halo resepsionis Penginapan Kelapa Sawit, saya butuh bantuan untuk booking %s (%s, check-in %s).',
                $booking->booking_code,
                $booking->room_type_name_snapshot,
                $booking->check_in->translatedFormat('d M Y')
            )
        );

        return view('member.bookings.show', compact(
            'booking',
            'earnedPoints',
            'estimatedEarnPoints',
            'hasSettledPayment',
            'isDifferencePayment',
            'payableAmount',
            'canWriteReview',
            'canAddToCalendar',
            'canRequestChange',
            'canRequestCancel',
            'changeEligibility',
            'helpWhatsappUrl',
        ));
    }

    public function calendar(Booking $booking): Response
    {
        if ($booking->user_id !== auth()->id()) {
            abort(403);
        }

        if (! in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true)
            || $booking->check_out->startOfDay()->lt(today())) {
            abort(404);
        }

        $ics = BookingCalendarIcs::generate($booking);
        $filename = 'booking-' . strtolower($booking->booking_code) . '.ics';

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function cancel(Booking $booking)
    {
        if ($booking->user_id !== auth()->id()) {
            abort(403);
        }

        if ($booking->status !== \App\Enums\BookingStatus::PendingPayment) {
            return back()->with('error', 'Hanya booking yang menunggu pembayaran yang dapat dibatalkan.');
        }

        $cancelled = \Illuminate\Support\Facades\DB::transaction(function () use ($booking) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== \App\Enums\BookingStatus::PendingPayment) {
                return false;
            }

            // Do not allow direct unrefunded cancel if a settled payment already exists (e.g. change-request difference)
            if ($locked->payments()->where('status', \App\Enums\PaymentStatus::Paid->value)->exists()) {
                return 'has_paid_payment';
            }

            $fromStatus = $locked->status->value;

            $locked->update([
                'status' => \App\Enums\BookingStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancellation_reason' => 'Dibatalkan oleh pelanggan',
            ]);

            \App\Models\BookingStatusHistory::create([
                'booking_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => \App\Enums\BookingStatus::Cancelled->value,
                'reason' => 'Dibatalkan oleh pelanggan',
                'actor_type' => 'user',
                'actor_id' => auth()->id(),
                'created_at' => now(),
            ]);

            app(\App\Services\PromotionService::class)->releaseForBooking($locked);
            app(\App\Services\LoyaltyPointService::class)->reverseRedemptionForBooking($locked);

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($locked) {
                \App\Events\BookingCancelled::dispatch($locked);
            });

            return true;
        });

        if ($cancelled === 'has_paid_payment') {
            return back()->with('error', 'Pesanan ini sudah memiliki pembayaran terverifikasi. Gunakan formulir pengajuan pembatalan untuk proses refund.');
        }

        if (! $cancelled) {
            return back()->with('error', 'Hanya booking yang menunggu pembayaran yang dapat dibatalkan.');
        }

        return back()->with('success', 'Booking berhasil dibatalkan.');
    }
}
