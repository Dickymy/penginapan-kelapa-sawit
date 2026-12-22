<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingAccessService;
use App\Services\MidtransPaymentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private MidtransPaymentService $paymentService,
        private BookingAccessService $accessService,
    ) {}

    /**
     * Show payment page with Snap.js.
     */
    public function pay(Request $request, string $bookingCode): View|\Illuminate\Http\RedirectResponse
    {
        $booking = Booking::where('booking_code', $bookingCode)->firstOrFail();

        // Allow valid temporary signed links from email reminders and grant session access
        if (! $this->accessService->hasAccess($request, $booking) && $request->hasValidSignature()) {
            $this->accessService->grantAccess($request, $booking);
        }

        // Verify access
        if (! $this->accessService->hasAccess($request, $booking)) {
            abort(403, 'Anda tidak memiliki akses ke halaman pembayaran ini.');
        }

        if ($booking->isPaid() || $booking->status === \App\Enums\BookingStatus::Confirmed || $booking->total_amount <= 0) {
            return redirect()->route('booking.finish', $booking->booking_code)
                ->with('success', 'Booking Anda telah terkonfirmasi dan tidak memerlukan pembayaran.');
        }

        try {
            $result = $this->paymentService->createOrResumePayment($booking);
        } catch (\RuntimeException $e) {
            return view('public.booking.pay-error', [
                'booking' => $booking,
                'message' => $e->getMessage(),
            ]);
        }

        return view('public.booking.pay', [
            'booking' => $booking,
            'snapToken' => $result['snap_token'],
            'clientKey' => $result['client_key'],
            'payment' => $result['payment'],
        ]);
    }

    /**
     * Simulate successful payment (Local/Testing only).
     */
    public function simulate(Request $request, string $bookingCode)
    {
        if (app()->isProduction() || config('midtrans.is_production')) {
            abort(404);
        }

        $booking = Booking::where('booking_code', $bookingCode)->firstOrFail();

        if (! $this->accessService->hasAccess($request, $booking)) {
            abort(403, 'Anda tidak memiliki akses ke halaman pembayaran ini.');
        }

        $payment = $booking->payments()->latest()->first();

        if ($payment && $payment->status !== \App\Enums\PaymentStatus::Paid) {
            $payload = [
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ];
            $this->paymentService->processPaymentStatus($payment, $payload, null);
        }

        return redirect()->route('booking.finish', $booking->booking_code)
                         ->with('success', 'Pembayaran berhasil disimulasikan (Mode Uji Coba).');
    }

    /**
     * Post-payment redirect (informational only).
     */
    public function finish(Request $request, string $bookingCode): View|\Illuminate\Http\RedirectResponse
    {
        $booking = Booking::where('booking_code', $bookingCode)->firstOrFail();

        // Verify access (gracefully redirect guests whose mobile browser opened a new session after e-wallet redirect)
        if (!$this->accessService->hasAccess($request, $booking)) {
            if (! auth()->check()) {
                return redirect()->route('booking.my')
                    ->with('info', 'Sesi pembayaran Anda telah berakhir. Silakan masukkan kode booking dan nomor WhatsApp untuk melihat status pembayaran terbaru.');
            }
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Manual sync fallback (useful when Midtrans webhook is slightly delayed or on local testing)
        if ($booking->status === \App\Enums\BookingStatus::PendingPayment) {
            $payment = $booking->payments()->latest()->first();
            if ($payment && in_array($payment->status, [\App\Enums\PaymentStatus::Unpaid, \App\Enums\PaymentStatus::Pending], true)) {
                try {
                    $this->paymentService->reconcilePayment($payment);
                    $booking->refresh();
                } catch (\Throwable $e) {
                    // Ignore gracefully
                }
            }
        }

        return view('public.booking.finish', compact('booking'));
    }
}
