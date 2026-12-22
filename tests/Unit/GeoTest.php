<?php

namespace Tests\Unit;

use App\Support\Geo;
use PHPUnit\Framework\TestCase;

class GeoTest extends TestCase
{
    public function test_one_degree_of_latitude_is_about_111_km(): void
    {
        $metres = Geo::distanceMetres(41.0, 29.0, 42.0, 29.0);

        $this->assertEqualsWithDelta(111_195, $metres, 200);
    }

    public function test_same_point_is_zero_metres_but_at_least_one_walking_minute(): void
    {
        $this->assertSame(0.0, Geo::distanceMetres(41.0, 29.0, 41.0, 29.0));
        $this->assertSame(1, Geo::walkingMinutes(41.0, 29.0, 41.0, 29.0));
    }

    public function test_walking_minutes_use_detour_factor_and_80_metres_per_minute(): void
    {
        // 0.01° of latitude ≈ 1112 m → ×1.3 = 1445 m → / 80 = 18.07 → rounded up = 19 min
        $this->assertSame(19, Geo::walkingMinutes(41.00, 29.0, 41.01, 29.0));
    }
}
