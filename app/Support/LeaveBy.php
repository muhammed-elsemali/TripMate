<?php

namespace App\Support;

/**
 * "Leave by": when to leave so you arrive on time.
 *
 *   leave = target time − extra minutes (e.g. time at the airport) − travel time − safety margin
 *
 * Used by the airport "Going to the airport" helper and by "Arrive by" on /route.
 * Times are "HH:MM" (24 h). Travel times are approximate and do not include waiting.
 */
final class LeaveBy
{
    /** Safety margin added on top of the travel time (minutes). */
    public const MARGIN_MINUTES = 20;

    /**
     * @return array{time: string, previous_day: bool, minutes_before: int}
     */
    public static function calculate(string $targetTime, int $travelMinutes, int $extraMinutes = 0, int $margin = self::MARGIN_MINUTES): array
    {
        [$h, $m] = array_map('intval', explode(':', $targetTime));
        $before = $extraMinutes + $travelMinutes + $margin;
        $leave = $h * 60 + $m - $before;

        $previousDay = $leave < 0;
        $leave = (($leave % 1440) + 1440) % 1440;

        return [
            'time' => sprintf('%02d:%02d', intdiv($leave, 60), $leave % 60),
            'previous_day' => $previousDay,
            'minutes_before' => $before,
        ];
    }
}
