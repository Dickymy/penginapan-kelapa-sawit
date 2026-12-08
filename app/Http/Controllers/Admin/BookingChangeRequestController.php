<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BookingChangeResultMail;
use App\Models\BookingChangeRequest;
use App\Services\BookingChangeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingChangeRequestController extends Controller
{
    public function __construct(
        private BookingChangeService $bookingChangeService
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

        return view('admin.booking-changes.show', compact('bookingChangeRequest'));
    }

    public function approve(Request $request, BookingChangeRequest $bookingChangeRequest)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $adminId = (int) Auth::guard('admin')->id();

        try {
            $this->bookingChangeService->approveRequest($bookingChangeRequest, $adminId, $request->notes);

            $recipientEmail = $bookingChangeRequest->user?->email ?? $bookingChangeRequest->booking?->guest_email;
            if (filled($recipientEmail)) {
                try {
                    Mail::to($recipientEmail)->send(new BookingChangeResultMail($bookingChangeRequest->fresh(['booking', 'user'])));
                } catch (\Throwable $mailError) {
                    Log::warning('Gagal mengirim email hasil persetujuan ubah booking', [
                        'request_id' => $bookingChangeRequest->id,
                        'error' => $mailError->getMessage(),
                    ]);
                }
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

            $recipientEmail = $bookingChangeRequest->user?->email ?? $bookingChangeRequest->booking?->guest_email;
            if (filled($recipientEmail)) {
                try {
                    Mail::to($recipientEmail)->send(new BookingChangeResultMail($bookingChangeRequest->fresh(['booking', 'user'])));
                } catch (\Throwable $mailError) {
                    Log::warning('Gagal mengirim email hasil penolakan ubah booking', [
                        'request_id' => $bookingChangeRequest->id,
                        'error' => $mailError->getMessage(),
                    ]);
                }
            }

            return back()->with('success', 'Pengajuan perubahan berhasil ditolak.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menolak: ' . $e->getMessage());
        }
    }
}
