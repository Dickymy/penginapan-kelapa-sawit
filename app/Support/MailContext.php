<?php

namespace App\Support;

use App\Models\Setting;

class MailContext
{
    /**
     * Gather shared property metadata for email templates from Settings & config.
     *
     * @return array{
     *     property_name: string,
     *     address: string,
     *     map_url: ?string,
     *     whatsapp_raw: ?string,
     *     whatsapp_url: ?string,
     *     check_in_time: ?string,
     *     check_in_label: string,
     *     check_in_phrase: string,
     *     check_out_time: string,
     *     check_out_label: string,
     *     check_out_phrase: string,
     *     logo_url: string,
     *     home_url: string,
     * }
     */
    public static function property(): array
    {
        $propertyName = trim((string) Setting::get('general', 'property_name', ''))
            ?: (string) config('app.name', 'Penginapan Kelapa Sawit');

        $address = trim((string) Setting::get('contact', 'address', ''))
            ?: 'Kota Bangun II, Kutai Kartanegara, Kalimantan Timur';

        $mapUrl = trim((string) Setting::get('contact', 'map_url', ''))
            ?: trim((string) Setting::get('contact', 'map_link', ''))
            ?: null;

        $whatsappRaw = trim((string) Setting::get('contact', 'whatsapp', '')) ?: null;
        $whatsappUrl = WhatsApp::url($whatsappRaw);

        $checkInTime = StayTimes::checkInTime();
        $checkOutTime = StayTimes::checkOutTime();

        $baseUrl = rtrim((string) config('app.url', 'https://penginapankelapasawit.biz.id'), '/');

        return [
            'property_name' => $propertyName,
            'address' => $address,
            'map_url' => $mapUrl,
            'whatsapp_raw' => $whatsappRaw,
            'whatsapp_url' => $whatsappUrl,
            'check_in_time' => $checkInTime,
            'check_in_label' => StayTimes::checkInLabel(),
            'check_in_phrase' => StayTimes::checkInPhrase(),
            'check_out_time' => $checkOutTime,
            'check_out_label' => StayTimes::checkOutLabel(),
            'check_out_phrase' => StayTimes::checkOutPhrase(),
            'logo_url' => $baseUrl . '/images/logo.png',
            'home_url' => $baseUrl,
        ];
    }

    /**
     * Extract a friendly first name for natural Indonesian greeting.
     */
    public static function firstName(?string $fullName, string $fallback = 'Tamu'): string
    {
        $clean = trim((string) $fullName);
        if ($clean === '') {
            return $fallback;
        }

        $parts = preg_split('/\s+/', $clean);

        return $parts[0] ?? $clean;
    }
}
