<?php

namespace App\Support;

class ArrivalTimeSlots
{
    /**
     * Generate arrival time slot options based on booking config.
     *
     * @return array<string, string> value => label pairs
     */
    public static function generate(): array
    {
        $start = StayTimes::earliestArrivalTime();
        $end = StayTimes::latestArrivalTime();

        $slots = [];
        $current = \Carbon\Carbon::createFromFormat('H:i', $start);
        $endTime = \Carbon\Carbon::createFromFormat('H:i', $end);

        while ($current->lte($endTime)) {
            $value = $current->format('H:i');
            $slots[$value] = $value . ' WITA';
            $current->addMinutes(30);
        }

        // Add "unknown" option for guests who are not sure
        $slots['unknown'] = 'Belum pasti — akan kabari lewat WhatsApp';

        return $slots;
    }

    /**
     * Get valid arrival time values for validation.
     *
     * @return array<string>
     */
    public static function validValues(): array
    {
        return array_keys(self::generate());
    }
}
