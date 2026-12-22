<?php

namespace App\Http\Controllers\Member;

use App\Enums\BookingStatus;
use App\Exceptions\RoomNotAvailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\CalculateBookingChangeRequest;
use App\Http\Requests\Member\StoreBookingCancellationRequest;
use App\Http\Requests\Member\StoreBookingChangeRequest;
use App\Mail\BookingChangeRequestMail;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\RoomType;
use App\Services\BookingChangeService;
use App\Services\EmailDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingChangeRequestController extends Controller
{
    public function __construct(
        private BookingChangeService $bookingChangeService,
        private EmailDispatcher $emailDispatcher,
    ) {}

    public function create(Booking $booking, Request $request): View|RedirectResponse
    {
        if ($booking->user_id !== auth()->id() || $booking->status !== BookingStatus::Confirmed) {
            abort(403, 'Anda tidak diizinkan mengubah booking ini.');
        }

        $changeEligibility = $this->bookingChangeService->eligibility($booking);
        if (! $changeEligibility['can_change']) {
            return redirect()->route('member.bookings.show', $booking)
                ->with('error', $changeEligibility['change_block_message']);
        }

        $booking->load(['room.roomType', 'addons']);

        $roomTypes = RoomType::active()->ordered()->get();

        // Pastikan tipe kamar saat ini tetap muncul dalam daftar meskipun sedang nonaktif
        $currentRoomType = $booking->room?->roomType;
        if ($currentRoomType && ! $roomTypes->contains('id', $currentRoomType->id)) {
            $roomTypes->prepend($currentRoomType);
        }

        $roomTypesMeta = $roomTypes->mapWithKeys(fn (RoomType $rt) => [
            (string) $rt->id => [
                'id' => $rt->id,
                'name' => $rt->name,
                'base_price' => (int) $rt->base_price,
                'capacity' => (int) $rt->capacity,
                'max_guests' => $this->bookingChangeService->maxGuestsForRoomType($rt),
            ],
        ]);

        return view('member.bookings.change', compact('booking', 'roomTypes', 'roomTypesMeta', 'changeEligibility'));
    }

    public function store(StoreBookingChangeRequest $request, Booking $booking): RedirectResponse
    {
        try {
            $changeRequest = $this->bookingChangeService->submitRequest(
                $booking,
                $request->validated(),
                $request->input('type'),
                (int) auth()->id()
            );

            // Kirim email notifikasi ke penerima admin yang dikonfigurasi
            $this->emailDispatcher->sendToAdminsOnce(
                type: 'booking_change_request',
                mailableFactory: fn () => new BookingChangeRequestMail($changeRequest),
                baseDedupeKey: "booking_change_request:{$changeRequest->id}",
                booking: $booking,
                metadata: ['change_request_id' => $changeRequest->id],
            );

            return redirect()->route('member.bookings.show', $booking)
                ->with('toast_success', 'Pengajuan perubahan berhasil dikirim dan sedang ditinjau admin.');
        } catch (RoomNotAvailableException|\InvalidArgumentException|\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim pengajuan perubahan. Silakan coba lagi.')->withInput();
        }
    }

    public function calculateChange(CalculateBookingChangeRequest $request, Booking $booking): JsonResponse
    {
        try {
            $preview = $this->bookingChangeService->previewChange($booking, $request->validated());

            return response()->json($preview);
        } catch (\Throwable $e) {
            return response()->json([
                'is_available' => false,
                'has_changes' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function cancelPending(BookingChangeRequest $bookingChangeRequest): RedirectResponse
    {
        $booking = $bookingChangeRequest->booking;

        if (! $booking || (int) $booking->user_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki izin membatalkan pengajuan ini.');
        }

        try {
            $this->bookingChangeService->cancelPendingRequest($bookingChangeRequest, (int) auth()->id());

            return redirect()->route('member.bookings.show', $booking)
                ->with('toast_success', 'Pengajuan perubahan berhasil dibatalkan.');
        } catch (\RuntimeException $e) {
            return redirect()->route('member.bookings.show', $booking)
                ->with('error', $e->getMessage());
        }
    }

    public function createCancel(Booking $booking): View|RedirectResponse
    {
        if ($booking->user_id !== auth()->id() || $booking->status !== BookingStatus::Confirmed) {
            abort(403, 'Anda tidak diizinkan membatalkan booking ini.');
        }

        $changeEligibility = $this->bookingChangeService->eligibility($booking);
        if (! $changeEligibility['can_cancel']) {
            return redirect()->route('member.bookings.show', $booking)
                ->with('error', $changeEligibility['cancel_block_message']);
        }

        try {
            $preview = $this->bookingChangeService->previewCancellation($booking);
        } catch (\Exception $e) {
            return redirect()->route('member.bookings.show', $booking)
                ->with('error', $e->getMessage());
        }

        return view('member.bookings.cancel', compact('booking', 'preview'));
    }

    public function storeCancel(StoreBookingCancellationRequest $request, Booking $booking): RedirectResponse
    {
        try {
            $changeRequest = $this->bookingChangeService->submitCancellation(
                $booking,
                $request->validated(),
                (int) auth()->id()
            );

            // Kirim email notifikasi ke penerima admin yang dikonfigurasi
            $this->emailDispatcher->sendToAdminsOnce(
                type: 'booking_change_request',
                mailableFactory: fn () => new BookingChangeRequestMail($changeRequest),
                baseDedupeKey: "booking_change_request:{$changeRequest->id}",
                booking: $booking,
                metadata: ['change_request_id' => $changeRequest->id],
            );

            return redirect()->route('member.bookings.show', $booking)
                ->with('toast_success', 'Pengajuan pembatalan berhasil dikirim. Admin akan segera memprosesnya.');
        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }
    }
}
