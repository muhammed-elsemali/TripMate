<?php

namespace App\Services\Routing;

use App\Enums\RoutePreference;
use App\Support\Fare;

/**
 * The result of RoutePlanner: an ordered list of legs plus totals.
 *
 * All numbers are estimates from our simplified graph, so $approximate is always true.
 * totalMinutes = ride + walking minutes + the transfer allowance (3 min per change).
 */
final readonly class Route
{
    /** @param list<Leg> $legs */
    public function __construct(
        public RoutePreference $preference,
        public array $legs,
        public int $totalMinutes,
        public int $walkingMinutes,
        public float $fareUnits,
        public int $transfers,
        public bool $approximate = true,
    ) {}

    public function firstLeg(): ?Leg
    {
        return $this->legs[0] ?? null;
    }

    public function lastLeg(): ?Leg
    {
        return $this->legs[count($this->legs) - 1] ?? null;
    }

    /** Legs that are a ride (not walking). */
    public function rides(): array
    {
        return array_values(array_filter($this->legs, fn (Leg $leg) => ! $leg->isWalk()));
    }

    /** True when a leg uses a less certain connection (show "Check the timetable before you go"). */
    public function needsCheck(): bool
    {
        foreach ($this->legs as $leg) {
            if ($leg->needsCheck) {
                return true;
            }
        }

        return false;
    }

    /** "About 54 TL" (only when config tripmate.fare_try is set) or a level: Free / Low / Medium. */
    public function priceLabel(): string
    {
        return Fare::label($this->fareUnits);
    }

    public function priceLevel(): string
    {
        return Fare::level($this->fareUnits);
    }
}
