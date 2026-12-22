<?php

namespace App\Support;

/**
 * Writes a number of minutes for people, with correct plurals in every language:
 *   ar: "45 دقيقة", "ساعتان", "3 ساعات و15 دقيقة"
 *   tr: "45 dk", "2 sa", "3 sa 15 dk"
 *   en: "45 min", "2 h", "3 h 15 min"
 * Rules live in lang/{ar,tr,en}/duration.php.
 */
class Duration
{
    public static function format(int $minutes): string
    {
        $h = intdiv(max(0, $minutes), 60);
        $m = max(0, $minutes) % 60;

        $hours = trans_choice('duration.hours', $h, ['count' => $h]);
        $mins = trans_choice('duration.minutes', $m, ['count' => $m]);

        return match (true) {
            $h === 0 => $mins,
            $m === 0 => $hours,
            default => __('duration.both', ['hours' => $hours, 'minutes' => $mins]),
        };
    }
}
