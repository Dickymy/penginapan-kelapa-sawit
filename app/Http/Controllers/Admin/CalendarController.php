<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CalendarController extends Controller
{
    public function index()
    {
        $roomTypes = RoomType::active()->orderBy('sort_order')->get(['id', 'name']);

        return view('admin.calendar.index', compact('roomTypes'));
    }

    public function data(Request $request)
    {
        try {
            $startDate = Carbon::parse($request->input('start_date', now()->startOfMonth()->toDateString()))->startOfDay();
            $endDate = Carbon::parse($request->input('end_date', now()->endOfMonth()->toDateString()))->endOfDay();
        } catch (\Throwable) {
            $startDate = now()->startOfMonth()->startOfDay();
            $endDate = now()->endOfMonth()->endOfDay();
        }

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();

        $rooms = Room::with('roomType')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($room) {
                return [
                    'id' => $room->id,
                    'name' => $room->name,
                    'room_type_id' => $room->room_type_id,
                    'room_type' => $room->roomType?->name ?? '-',
                ];
            });

        // Get active & historical overlapping bookings (exclude already-expired pending_payment)
        $bookings = Booking::with('room.roomType')
            ->where(function ($q) {
                $q->whereIn('status', [
                    BookingStatus::Confirmed->value,
                    BookingStatus::CheckedIn->value,
                    BookingStatus::CheckedOut->value,
                    BookingStatus::Completed->value,
                ])->orWhere(function ($sub) {
                    $sub->where('status', BookingStatus::PendingPayment->value)
                        ->where(function ($exp) {
                            $exp->whereNull('payment_expires_at')
                                ->orWhere('payment_expires_at', '>', now());
                        });
                });
            })
            ->where(function ($query) use ($startDateStr, $endDateStr) {
                $query->where('check_in', '<=', $endDateStr)
                    ->where('check_out', '>', $startDateStr);
            })
            ->get()
            ->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'room_id' => $booking->room_id,
                    'guest_name' => $booking->guest_name,
                    'guest_phone' => $booking->guest_whatsapp,
                    'check_in' => $booking->check_in?->toDateString(),
                    'check_out' => $booking->check_out?->toDateString(),
                    'nights' => $booking->check_in && $booking->check_out ? max(1, (int) $booking->check_in->diffInDays($booking->check_out)) : 1,
                    'total_amount' => (int) $booking->total_amount,
                    'status' => $booking->status instanceof BookingStatus ? $booking->status->value : (string) $booking->status,
                    'status_label' => $booking->status instanceof BookingStatus ? $booking->status->label() : (string) $booking->status,
                ];
            });

        // Room blocks use half-open [start_date, end_date) interval (or indefinite when end_date is null)
        $roomBlocks = RoomBlock::where(function ($query) use ($startDateStr, $endDateStr) {
            $query->where('start_date', '<=', $endDateStr)
                ->where(function ($sub) use ($startDateStr) {
                    $sub->where('end_date', '>', $startDateStr)
                        ->orWhereNull('end_date');
                });
        })->get()->map(function ($block) {
            return [
                'id' => $block->id,
                'room_id' => $block->room_id,
                'start_date' => $block->start_date?->toDateString(),
                'end_date' => $block->end_date?->toDateString(),
                'reason' => $block->reason ?? 'Diblokir',
            ];
        });

        return response()->json([
            'rooms' => $rooms,
            'bookings' => $bookings,
            'room_blocks' => $roomBlocks,
        ]);
    }
}
