<?php

namespace App\Support;

/**
 * Turns relative "fare units" (normal ride = 1, ferry = 1.5) into something people understand.
 * We show lira ONLY when config('tripmate.fare_try') was set by a human who checked the real fare.
 */
class Fare
{
    /** "About 54 TL", or the level: Free / Low / Medium. */
    public static function label(float $fareUnits): string
    {
        $fare = config('tripmate.fare_try');

        if ($fare !== null && $fareUnits > 0) {
            return __('About :amount TL', ['amount' => (int) round($fareUnits * $fare)]);
        }

        return __('places.price_levels.'.self::level($fareUnits));
    }

    /** free = walking only, low = up to 2 normal rides, medium = more. */
    public static function level(float $fareUnits): string
    {
        return match (true) {
            $fareUnits <= 0 => 'free',
            $fareUnits <= 2 => 'low',
            default => 'medium',
        };
    }
}
