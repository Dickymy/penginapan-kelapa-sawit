<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Setting;
use Carbon\Carbon;

class BookingCalendarIcs
{
    public static function generate(Booking $booking): string
    {
        $tz = 'Asia/Makassar';
        $checkInTime = StayTimes::calendarStartTime($booking->arrival_estimate);
        $checkOutTime = StayTimes::checkOutTime();

        $start = Carbon::parse($booking->check_in->format('Y-m-d') . ' ' . $checkInTime, $tz);
        $end = Carbon::parse($booking->check_out->format('Y-m-d') . ' ' . $checkOutTime, $tz);
        $dtStamp = now()->utc()->format('Ymd\THis\Z');

        $propertyName = trim((string) Setting::get('general', 'property_name', 'Penginapan Kelapa Sawit')) ?: 'Penginapan Kelapa Sawit';
        $address = trim((string) Setting::get('contact', 'address', '')) ?: ($propertyName . ', Kota Bangun, Kalimantan Timur');

        $summary = "{$propertyName} — {$booking->room_type_name_snapshot}";

        $descLines = [
            "Kode Booking: {$booking->booking_code}",
            "Tipe Kamar: {$booking->room_type_name_snapshot}",
        ];
        if ($booking->room_name_snapshot) {
            $descLines[] = "Kamar: {$booking->room_name_snapshot}";
        }
        $descLines[] = "Durasi: {$booking->nights} malam ({$booking->guest_count} tamu)";
        $descLines[] = 'Check-in ' . StayTimes::checkInPhrase() . ' · Check-out ' . StayTimes::checkOutPhrase();

        $uid = strtolower($booking->booking_code) . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'penginapankelapasawit.local');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Penginapan Kelapa Sawit//Booking Calendar//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VTIMEZONE',
            'TZID:Asia/Makassar',
            'BEGIN:STANDARD',
            'DTSTART:19700101T000000',
            'TZOFFSETFROM:+0800',
            'TZOFFSETTO:+0800',
            'TZNAME:WITA',
            'END:STANDARD',
            'END:VTIMEZONE',
            'BEGIN:VEVENT',
            'UID:' . self::escape($uid),
            'DTSTAMP:' . $dtStamp,
            'DTSTART;TZID=Asia/Makassar:' . $start->format('Ymd\THis'),
            'DTEND;TZID=Asia/Makassar:' . $end->format('Ymd\THis'),
            'SUMMARY:' . self::escape($summary),
            'LOCATION:' . self::escape($address),
            'DESCRIPTION:' . self::escape(implode("\n", $descLines)),
            'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines) . "\r\n";
    }

    private static function escape(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $value
        );
    }
}
