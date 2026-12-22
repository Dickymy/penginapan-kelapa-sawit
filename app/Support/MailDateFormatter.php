<?php

namespace App\Support;

use Carbon\CarbonInterface;

class MailDateFormatter
{
    private const DAYS = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    private const MONTHS_SHORT = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Format date with Indonesian day name: "Selasa, 15 Des 2026".
     */
    public static function fullDate(CarbonInterface $date): string
    {
        $day = self::DAYS[$date->dayOfWeek] ?? '';
        $month = self::MONTHS_SHORT[$date->month] ?? $date->format('M');

        return sprintf('%s, %d %s %d', $day, $date->day, $month, $date->year);
    }

    /**
     * Format short date: "15 Des 2026".
     */
    public static function shortDate(CarbonInterface $date): string
    {
        $month = self::MONTHS_SHORT[$date->month] ?? $date->format('M');

        return sprintf('%d %s %d', $date->day, $month, $date->year);
    }

    /**
     * Format compact range for email subjects: "15–17 Des" or "30 Des–2 Jan".
     */
    public static function subjectRange(CarbonInterface $checkIn, CarbonInterface $checkOut): string
    {
        $inMonth = self::MONTHS_SHORT[$checkIn->month] ?? $checkIn->format('M');
        $outMonth = self::MONTHS_SHORT[$checkOut->month] ?? $checkOut->format('M');

        if ($checkIn->month === $checkOut->month && $checkIn->year === $checkOut->year) {
            return sprintf('%d–%d %s', $checkIn->day, $checkOut->day, $inMonth);
        }

        return sprintf('%d %s–%d %s', $checkIn->day, $inMonth, $checkOut->day, $outMonth);
    }

    /**
     * Format timestamp in WITA: "15 Des 2026, 14:30 WITA".
     */
    public static function dateTimeWita(CarbonInterface $dateTime): string
    {
        $local = $dateTime->copy()->timezone('Asia/Makassar');
        $month = self::MONTHS_SHORT[$local->month] ?? $local->format('M');

        return sprintf('%d %s %d, %s WITA', $local->day, $month, $local->year, $local->format('H:i'));
    }

    /**
     * Format Rupiah consistently: "Rp150.000".
     */
    public static function rupiah(int|float $amount): string
    {
        return 'Rp' . number_format((int) round($amount), 0, ',', '.');
    }
}
