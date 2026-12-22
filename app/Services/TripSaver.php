<?php

namespace App\Services;

use App\Models\Trip;
use App\Models\User;
use App\Services\Trips\TripOptions;
use App\Services\Trips\TripSnapshot;
use Illuminate\Support\Facades\Cache;

/**
 * Saves a plan as a Trip for a user.
 *
 * The plan is built AGAIN on the server from the same choices (we never trust a plan sent by
 * the browser), then stored as a snapshot.
 *
 * Result: ['status' => 'created' | 'duplicate' | 'limit' | 'no_plan', 'trip' => ?Trip]
 */
class TripSaver
{
    public function __construct(private TripBuilder $builder) {}

    public function save(User $user, TripOptions $options): array
    {
        // A short lock per user: two clicks at the same moment cannot both save.
        return Cache::lock("save-trip:{$user->id}", 10)->block(5, function () use ($user, $options) {
            $query = $options->toQuery();

            // 1. The same plan saved less than a minute ago? Do not save it twice.
            $recent = $user->trips()
                ->where('created_at', '>=', now()->subSeconds(config('tripmate.trips.duplicate_seconds')))
                ->get()
                ->first(fn (Trip $trip) => $trip->query == $query);
            if ($recent) {
                return ['status' => 'duplicate', 'trip' => $recent];
            }

            // 2. Limit per user.
            if ($user->trips()->count() >= config('tripmate.trips.max_per_user')) {
                return ['status' => 'limit', 'trip' => null];
            }

            // 3. Build the plan again and store its snapshot.
            $plan = $this->builder->build($options);
            if (! $plan) {
                return ['status' => 'no_plan', 'trip' => null];
            }

            $snapshot = TripSnapshot::fromPlan($plan);
            $trip = $user->trips()->create([
                'title' => TripSnapshot::defaultTitle($snapshot),
                'plan' => $snapshot,
                'query' => $query,
            ]);

            return ['status' => 'created', 'trip' => $trip];
        });
    }
}
