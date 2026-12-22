<?php

namespace App\Services\Trips;

use App\Enums\RoutePreference;
use App\Models\Place;

/**
 * Everything the traveller chose on the "Plan a trip" form.
 */
final readonly class TripOptions
{
    /**
     * @param  string  $duration  'half' or 'full' (see config tripmate.trip.durations)
     * @param  string  $startTime  "09:30"
     * @param  list<string>  $exclude  slugs of places NOT to use ("Another idea")
     */
    public function __construct(
        public StartPoint $start,
        public string $mood,
        public RoutePreference $preference = RoutePreference::Fastest,
        public string $duration = 'half',
        public string $startTime = '09:30',
        public array $exclude = [],
    ) {}

    /** Time budget in minutes (half day ≈ 240, full day ≈ 480). */
    public function budgetMinutes(): int
    {
        return (int) config("tripmate.trip.durations.{$this->duration}", 240);
    }

    /** The options as URL parameters, so a plan can be shared as a link. */
    public function toQuery(array $override = []): array
    {
        return array_filter(array_merge([
            'from' => $this->start->code(),
            'mood' => $this->mood,
            'time' => $this->duration,
            'pref' => $this->preference->value,
            'start' => $this->startTime,
            'exclude' => implode(',', $this->exclude),
        ], $override), fn ($value) => $value !== '' && $value !== null);
    }

    /**
     * Rebuild options from saved URL parameters (e.g. after login, or "Plan again").
     * Returns null when something is not valid any more (e.g. a place was removed).
     */
    public static function fromQuery(array $query): ?self
    {
        $start = StartPoint::resolve($query['from'] ?? null);
        $mood = $query['mood'] ?? null;
        $duration = $query['time'] ?? 'half';
        $preference = RoutePreference::tryFrom($query['pref'] ?? 'fastest');
        $startTime = $query['start'] ?? config('tripmate.trip.default_start');

        if (! $start || ! is_string($mood) || ! array_key_exists($mood, config('moods'))
            || ! array_key_exists($duration, config('tripmate.trip.durations')) || ! $preference
            || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $startTime)) {
            return null;
        }

        $exclude = array_filter(explode(',', (string) ($query['exclude'] ?? '')));
        $exclude = $exclude ? Place::whereIn('slug', $exclude)->pluck('slug')->all() : [];

        return new self($start, $mood, $preference, $duration, $startTime, $exclude);
    }
}
