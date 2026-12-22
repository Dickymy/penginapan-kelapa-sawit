<?php

namespace App\Support;

use App\Models\Setting;

class StayTimes
{
    private const MISSING = '__STAY_TIME_MISSING__';

    /**
     * Configured fixed check-in time (HH:MM), or null when check-in is flexible.
     */
    public static function checkInTime(): ?string
    {
        $fromSetting = Setting::get('booking', 'check_in_time', self::MISSING);

        if ($fromSetting !== self::MISSING) {
            return self::normalizeOptionalTime($fromSetting);
        }

        return self::normalizeOptionalTime(config('booking.check_in_time'));
    }

    public static function isCheckInFlexible(): bool
    {
        return self::checkInTime() === null;
    }

    /**
     * Configured maximum check-out time (HH:MM). Defaults to 13:00.
     */
    public static function checkOutTime(): string
    {
        $fromSetting = Setting::get('booking', 'check_out_time', self::MISSING);

        if ($fromSetting !== self::MISSING) {
            $normalized = self::normalizeOptionalTime($fromSetting);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return self::normalizeOptionalTime(config('booking.check_out_time', '13:00')) ?? '13:00';
    }

    /**
     * Earliest selectable arrival time slot (HH:MM). Defaults to 06:00.
     */
    public static function earliestArrivalTime(): string
    {
        return self::normalizeOptionalTime(config('booking.earliest_arrival_time', '06:00')) ?? '06:00';
    }

    /**
     * Latest selectable arrival time slot (HH:MM). Defaults to 23:30.
     */
    public static function latestArrivalTime(): string
    {
        return self::normalizeOptionalTime(config('booking.latest_arrival_time', '23:30')) ?? '23:30';
    }

    /**
     * Short display label for check-in time.
     * E.g. "Fleksibel" or "Mulai 12:00 WITA".
     */
    public static function checkInLabel(): string
    {
        $time = self::checkInTime();

        return $time !== null ? "Mulai {$time} WITA" : 'Fleksibel';
    }

    /**
     * Short display label for check-out time.
     * E.g. "Maks. 13:00 WITA".
     */
    public static function checkOutLabel(): string
    {
        return 'Maks. ' . self::checkOutTime() . ' WITA';
    }

    /**
     * Concise inline phrase for check-in time in sentences/emails.
     * E.g. "fleksibel" or "mulai 12:00 WITA".
     */
    public static function checkInPhrase(): string
    {
        $time = self::checkInTime();

        return $time !== null ? "mulai {$time} WITA" : 'fleksibel';
    }

    /**
     * Concise inline phrase for check-out time in sentences/emails.
     * E.g. "maks. 13:00 WITA".
     */
    public static function checkOutPhrase(): string
    {
        return 'maks. ' . self::checkOutTime() . ' WITA';
    }

    /**
     * Format HH:MM using dot separator (e.g. 13.00) for Indonesian prose.
     */
    public static function formatDot(string $time): string
    {
        return str_replace(':', '.', $time);
    }

    /**
     * Fallback start clock (HH:MM) for calendar ICS export when check-in is flexible.
     */
    public static function calendarStartTime(?string $arrivalEstimate = null): string
    {
        $fixedCheckIn = self::checkInTime();
        if ($fixedCheckIn !== null) {
            return $fixedCheckIn;
        }

        return self::normalizeOptionalTime($arrivalEstimate) ?? '12:00';
    }

    private static function normalizeOptionalTime(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        if ($trimmed === '') {
            return null;
        }

        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $trimmed) === 1 ? $trimmed : null;
    }
}
