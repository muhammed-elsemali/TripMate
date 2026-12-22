<?php

namespace App\Services\Trips;

use App\Support\Fare;
use Carbon\CarbonImmutable;

/**
 * The result of TripBuilder: ordered stops and totals.
 * reasons() explains the plan; TripSnapshot::fromPlan() turns it into a saved/printable array.
 * All times and totals are approximate.
 */
final readonly class TripPlan
{
    /**
     * @param  list<TripStop>  $stops
     * @param  int  $skippedFar  matching places left out because they were too far from the start
     */
    public function __construct(
        public TripOptions $options,
        public array $stops,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public int $travelMinutes,
        public int $walkingMinutes,
        public int $visitMinutes,
        public float $fareUnits,
        public int $rides,
        public int $skippedFar = 0,
    ) {}

    /** "Why this plan?" sentences in the current language. @return list<string> */
    public function reasons(): array
    {
        return TripSnapshot::reasons(TripSnapshot::fromPlan($this));
    }

    public function totalMinutes(): int
    {
        return $this->travelMinutes + $this->visitMinutes;
    }

    /** True when any leg uses a less certain connection → show the timetable warning. */
    public function needsCheck(): bool
    {
        foreach ($this->stops as $stop) {
            if ($stop->route->needsCheck()) {
                return true;
            }
        }

        return false;
    }

    public function priceLabel(): string
    {
        return Fare::label($this->fareUnits);
    }

    /** @return list<string> */
    public function slugs(): array
    {
        return array_map(fn (TripStop $stop) => $stop->place->slug, $this->stops);
    }
}
