<?php

namespace App\Support;

/**
 * Small geography helpers.
 */
class Geo
{
    /** Streets are not straight lines: real walking distance ≈ straight distance × 1.3. */
    public const DETOUR_FACTOR = 1.3;

    /** An average walking speed: about 80 metres per minute (≈ 4.8 km/h). */
    public const METRES_PER_MINUTE = 80;

    /**
     * Straight-line distance in metres between two points on Earth (the "haversine" formula).
     */
    public static function distanceMetres(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // metres
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadius * asin(min(1, sqrt($a)));
    }

    /** Approximate walking minutes between two points (at least 1 minute). */
    public static function walkingMinutes(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $metres = self::distanceMetres($lat1, $lng1, $lat2, $lng2) * self::DETOUR_FACTOR;

        return max(1, (int) ceil($metres / self::METRES_PER_MINUTE));
    }
}
