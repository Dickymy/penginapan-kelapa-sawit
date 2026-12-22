<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BookingChangeResultMail;
use App\Models\BookingChangeRequest;
use App\Services\BookingChangeService;
use App\Services\EmailDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookingChangeRequestController extends Controller
{
    public function __construct(
        private BookingChangeService $bookingChangeService,
        private EmailDispatcher $emailDispatcher,
    ) {}

    public function index()
    {
        $requests = BookingChangeRequest::with(['booking', 'user'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15);

        return view('admin.booking-changes.index', compact('requests'));
    }

    public function show(BookingChangeRequest $bookingChangeRequest)
    {
        $bookingChangeRequest->load(['booking.room.roomType', 'user', 'processedByAdmin']);

        $adminCutoffWarning = null;
        if ($bookingChangeRequest->status === 'pending' && $bookingChangeRequest->type !== 'cancellation' && $bookingChangeRequest->booking) {
            $minDays = $this->bookingChangeService->changeMinDaysBeforeCheckIn();
            $daysUntilCheckIn = (int) today()->startOfDay()->diffInDays(
                $bookingChangeRequest->booking->check_in->copy()->startOfDay(),
                false
            );

            if ($daysUntilCheckIn < 0) {
                $adminCutoffWarning = 'Tanggal check-in booking asal sudah lewat. Pastikan keputusan ini sudah dikoordinasikan dengan tamu sebelum menyetujui.';
            } elseif ($daysUntilCheckIn < $minDays) {
                $label = $daysUntilCheckIn === 0 ? 'hari H check-in' : "H-{$daysUntilCheckIn} sebelum check-in";
                $adminCutoffWarning = "Perhatian: jadwal check-in booking ini sudah memasuki {$label} (melewati batas pengajuan member H-{$minDays}). Anda tetap dapat menyetujui secara manual jika disepakati bersama tamu.";
            }
        }

        return view('admin.booking-changes.show', compact('bookingChangeRequest', 'adminCutoffWarning'));
    }

    public function approve(Request $request, BookingChangeRequest $bookingChangeRequest)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $adminId = (int) Auth::guard('admin')->id();

        try {
            $this->bookingChangeService->approveRequest($bookingChangeRequest, $adminId, $request->notes);

            $freshRequest = $bookingChangeRequest->fresh(['booking', 'user']);
            $recipientEmail = $freshRequest->user?->email ?? $freshRequest->booking?->guest_email;
            if (filled($recipientEmail)) {
                $this->emailDispatcher->sendOnce(
                    type: 'booking_change_result',
                    recipient: $recipientEmail,
                    mailable: new BookingChangeResultMail($freshRequest),
                    dedupeKey: "booking_change_result:{$freshRequest->id}:approved",
                    booking: $freshRequest->booking,
                    user: $freshRequest->user,
                    metadata: ['change_request_id' => $freshRequest->id],
                );
            }

            return back()->with('success', 'Pengajuan perubahan berhasil disetujui.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyetujui: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, BookingChangeRequest $bookingChangeRequest)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $adminId = (int) Auth::guard('admin')->id();

        try {
            $this->bookingChangeService->rejectRequest($bookingChangeRequest, $adminId, $request->notes);

            $freshRequest = $bookingChangeRequest->fresh(['booking', 'user']);
            $recipientEmail = $freshRequest->user?->email ?? $freshRequest->booking?->guest_email;
            if (filled($recipientEmail)) {
                $this->emailDispatcher->sendOnce(
                    type: 'booking_change_result',
                    recipient: $recipientEmail,
                    mailable: new BookingChangeResultMail($freshRequest),
                    dedupeKey: "booking_change_result:{$freshRequest->id}:rejected",
                    booking: $freshRequest->booking,
                    user: $freshRequest->user,
                    metadata: ['change_request_id' => $freshRequest->id],
                );
            }

            return back()->with('success', 'Pengajuan perubahan berhasil ditolak.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menolak: ' . $e->getMessage());
        }
    }
}
