<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EmailPreferenceController extends Controller
{
    /**
     * One-click unsubscribe from non-essential booking emails (check-in reminders & review requests).
     * Essential transactional emails (payment confirmation, invoice, cancellation, change results)
     * are unaffected.
     */
    public function unsubscribe(Request $request, string $bookingCode): View|Response
    {
        $booking = Booking::where('booking_code', $bookingCode)->firstOrFail();

        if ($booking->email_unsubscribed_at === null) {
            $booking->update(['email_unsubscribed_at' => now()]);
        }

        // RFC 8058 one-click POST from Gmail/Apple Mail expects HTTP 200 OK
        if ($request->isMethod('post')) {
            return response('Unsubscribed', 200);
        }

        return view('public.email-unsubscribed', [
            'booking' => $booking,
        ]);
    }
}
