<?php

namespace Database\Factories;

use App\Models\Trip;
use App\Models\User;
use App\Services\Trips\TripSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fake saved trips for automatic tests only.
 *
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    public function definition(): array
    {
        $names = fn (string $ar, string $tr, string $en) => compact('ar', 'tr', 'en');

        return [
            'user_id' => User::factory(),
            'title' => 'Test trip '.$this->faker->unique()->numberBetween(1, 99999),
            'is_shared' => false,
            'public_token' => null,
            'query' => ['from' => 'place:ayasofya', 'mood' => 'history', 'time' => 'half', 'pref' => 'fastest', 'start' => '09:30'],
            'plan' => [
                'version' => TripSnapshot::VERSION,
                'start' => ['code' => 'place:ayasofya', 'names' => $names('آيا صوفيا', 'Ayasofya', 'Hagia Sophia')],
                'mood' => 'history', 'preference' => 'fastest', 'duration' => 'half', 'start_time' => '09:30',
                'starts_at' => '09:30', 'ends_at' => '10:25',
                'totals' => ['travel' => 10, 'walking' => 10, 'visit' => 45, 'fare_units' => 0, 'rides' => 0],
                'needs_check' => false,
                'facts' => ['skipped_far' => 0, 'excluded' => false, 'first_minutes' => 10],
                'stops' => [[
                    'slug' => 'yerebatan-sarnici',
                    'names' => $names('صهريج البازيليك', 'Yerebatan Sarnıcı', 'Basilica Cistern'),
                    'category' => 'historic', 'area' => 'fatih', 'lat' => 41.0084, 'lng' => 28.9779,
                    'visit_minutes' => 45, 'arrive' => '09:40', 'leave' => '10:25',
                    'route' => ['total' => 10, 'walking' => 10, 'legs' => [[
                        'mode' => 'walk', 'line' => null,
                        'from' => $names('آيا صوفيا', 'Ayasofya', 'Hagia Sophia'),
                        'to' => $names('صهريج البازيليك', 'Yerebatan Sarnıcı', 'Basilica Cistern'),
                        'to_code' => 'place:yerebatan-sarnici',
                        'minutes' => 10, 'needs_check' => false,
                    ]]],
                ]],
            ],
        ];
    }

    /** A trip with its public link turned on. */
    public function shared(): static
    {
        return $this->state(fn () => ['is_shared' => true, 'public_token' => str()->random(40)]);
    }
}
