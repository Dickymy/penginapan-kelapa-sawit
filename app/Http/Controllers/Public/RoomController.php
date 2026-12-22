<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(
        private AvailabilityService $availability,
    ) {}

    public function index(): View
    {
        $roomTypes = RoomType::active()
            ->ordered()
            ->with(['images', 'facilities' => fn ($q) => $q->active()->ordered(), 'rooms' => fn ($q) => $q->active()])
            ->get();

        return view('public.rooms.index', compact('roomTypes'));
    }

    public function show(string $slug): View
    {
        $roomType = RoomType::where('slug', $slug)
            ->active()
            ->with(['images', 'facilities' => fn ($q) => $q->active()->ordered()])
            ->firstOrFail();

        $reviews = \App\Models\Review::published()
            ->with('user')
            ->whereHas('booking.room', function ($query) use ($roomType) {
                $query->where('room_type_id', $roomType->id);
            })
            ->latest()
            ->limit(5)
            ->get();

        $isAvailableForSearch = null;
        $request = request();
        $rawCheckIn = $request->query('check_in');
        $rawCheckOut = $request->query('check_out');
        if (is_string($rawCheckIn) && is_string($rawCheckOut) && $rawCheckIn !== '' && $rawCheckOut !== '') {
            try {
                $checkIn = Carbon::parse($rawCheckIn)->startOfDay();
                $checkOut = Carbon::parse($rawCheckOut)->startOfDay();
                if ($checkIn->isValid()
                    && $checkOut->isValid()
                    && ! $checkIn->lt(today())
                    && $checkOut->isAfter($checkIn)
                    && $checkIn->diffInDays($checkOut) <= 90
                ) {
                    $availableRooms = $this->availability->findAvailableRooms($roomType->id, $checkIn, $checkOut);
                    $isAvailableForSearch = $availableRooms->isNotEmpty();
                }
            } catch (\Throwable $e) {
                // Ignore invalid date query params
            }
        }

        return view('public.rooms.show', compact('roomType', 'reviews', 'isAvailableForSearch'));
    }
}
