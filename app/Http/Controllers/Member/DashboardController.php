<?php

namespace App\Http\Controllers\Member;

use App\Enums\BookingStatus;
use App\Http\Controllers\Concerns\RendersMemberTab;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\BookingService;
use App\Services\LoyaltyPointService;
use App\Support\WhatsApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use RendersMemberTab;

    public function __construct(
        private readonly BookingService $bookingService,
        private readonly LoyaltyPointService $loyaltyService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = auth()->user();

        // Proactively expire overdue pending bookings, ended stays & overdue point lots before computing summary/cards
        $this->bookingService->expireOverduePendingBookingsForUser($user->id);
        $this->bookingService->autoCompleteEndedBookingsForUser($user->id);
        $this->loyaltyService->expirePointsForUser($user);

        // Refresh user so loyalty_balance_cache reflects any points just credited or expired
        $user->refresh();
        $pointBalance = $user->loyalty_balance_cache ?? 0;
        $pointValue = $pointBalance * $this->loyaltyService->pointValue();

        // Priority 1: Pending payment bookings (most urgent)
        $pendingPaymentBookings = $user->bookings()
            ->with('room.roomType.images')
            ->where('status', BookingStatus::PendingPayment)
            ->orderBy('payment_expires_at', 'asc')
            ->limit(4)
            ->get();

        // Priority 2: Currently checked in
        $checkedInBookings = $user->bookings()
            ->with('room.roomType.images')
            ->where('status', BookingStatus::CheckedIn)
            ->orderBy('check_out', 'asc')
            ->limit(3)
            ->get();

        // Priority 3: Upcoming confirmed bookings
        $upcomingBookings = $user->bookings()
            ->with('room.roomType.images')
            ->withExists([
                'changeRequests as has_pending_change_request' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->where('status', BookingStatus::Confirmed)
            ->where('check_in', '>=', today())
            ->orderBy('check_in', 'asc')
            ->limit(4)
            ->get();

        // Priority 4: Past bookings without reviews
        $reviewableBookings = $user->bookings()
            ->with('room.roomType.images')
            ->whereIn('status', [BookingStatus::CheckedOut, BookingStatus::Completed])
            ->doesntHave('review')
            ->orderBy('check_out', 'desc')
            ->limit(3)
            ->get();

        $activeBookings = $user->bookings()
            ->whereIn('status', [
                BookingStatus::PendingPayment,
                BookingStatus::Confirmed,
                BookingStatus::CheckedIn,
            ])
            ->count();

        $totalBookings = $user->bookings()->count();

        // Single "Langkah Berikutnya" spotlight card (highest priority actionable booking)
        $nextStep = null;
        if ($pendingPaymentBookings->isNotEmpty()) {
            $featured = $pendingPaymentBookings->shift();
            $nextStep = [
                'type' => 'pending',
                'eyebrow' => 'Langkah Berikutnya · Menunggu Pembayaran',
                'title' => 'Selesaikan pembayaran Anda',
                'booking' => $featured,
            ];
        } elseif ($checkedInBookings->isNotEmpty()) {
            $featured = $checkedInBookings->shift();
            $nextStep = [
                'type' => 'checked_in',
                'eyebrow' => 'Langkah Berikutnya · Sedang Menginap',
                'title' => 'Selamat beristirahat',
                'booking' => $featured,
            ];
        } elseif ($upcomingBookings->isNotEmpty()) {
            $featured = $upcomingBookings->shift();
            $daysUntil = (int) today()->diffInDays($featured->check_in->startOfDay(), false);
            $upcomingTitle = match (true) {
                $daysUntil <= 0 => 'Jadwal check-in hari ini',
                $daysUntil === 1 => 'Jadwal check-in besok',
                default => "Check-in {$daysUntil} hari lagi",
            };
            $nextStep = [
                'type' => 'upcoming',
                'eyebrow' => 'Langkah Berikutnya · Booking Akan Datang',
                'title' => $upcomingTitle,
                'booking' => $featured,
            ];
        } elseif ($reviewableBookings->isNotEmpty()) {
            $featured = $reviewableBookings->shift();
            $nextStep = [
                'type' => 'reviewable',
                'eyebrow' => 'Langkah Berikutnya · Menunggu Ulasan',
                'title' => 'Bagikan pengalaman menginap Anda',
                'booking' => $featured,
            ];
        }

        // Compact account completeness checklist (disappears automatically when 3/3 complete)
        $hasVerifiedEmail = $user->hasVerifiedEmail();
        $hasWhatsapp = filled($user->whatsapp);
        $hasPassword = filled($user->password);
        $checklistTotal = 3;
        $checklistDone = ($hasVerifiedEmail ? 1 : 0) + ($hasWhatsapp ? 1 : 0) + ($hasPassword ? 1 : 0);

        $accountChecklist = null;
        if ($checklistDone < $checklistTotal) {
            if (! $hasWhatsapp) {
                $accountChecklist = [
                    'done' => $checklistDone,
                    'total' => $checklistTotal,
                    'title' => 'Lengkapi nomor WhatsApp',
                    'subtitle' => "Kelengkapan akun {$checklistDone} dari {$checklistTotal} · Untuk konfirmasi resepsionis & isi otomatis.",
                    'action_label' => 'Tambahkan',
                    'action_href' => route('member.profile.whatsapp'),
                ];
            } elseif (! $hasPassword) {
                $accountChecklist = [
                    'done' => $checklistDone,
                    'total' => $checklistTotal,
                    'title' => 'Buat kata sandi cadangan',
                    'subtitle' => "Kelengkapan akun {$checklistDone} dari {$checklistTotal} · Supaya Anda juga bisa masuk dengan email.",
                    'action_label' => 'Atur',
                    'action_href' => route('member.profile.security'),
                ];
            }
        }

        $receptionWhatsappUrl = null;
        if ($nextStep && $nextStep['type'] === 'checked_in') {
            $propertyWa = trim((string) Setting::get('contact', 'whatsapp', ''));
            $receptionWhatsappUrl = WhatsApp::url(
                $propertyWa,
                'Halo resepsionis Penginapan Kelapa Sawit, saya tamu untuk booking ' . $nextStep['booking']->booking_code . '.'
            );
        }

        $showOnboarding = session()->pull('show_onboarding', false);
        $needsWhatsapp = ! $hasWhatsapp;

        return $this->renderMemberTab(
            request: $request,
            tab: 'summary',
            title: 'Ringkasan Akun',
            fullView: 'member.dashboard',
            partialView: 'member.tabs.summary',
            data: compact(
                'pointBalance',
                'pointValue',
                'activeBookings',
                'totalBookings',
                'nextStep',
                'accountChecklist',
                'receptionWhatsappUrl',
                'pendingPaymentBookings',
                'upcomingBookings',
                'checkedInBookings',
                'reviewableBookings',
                'showOnboarding',
                'needsWhatsapp',
            ),
        );
    }
}
