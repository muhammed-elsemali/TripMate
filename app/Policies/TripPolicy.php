<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Only the owner can see, rename, share or delete a trip.
 *
 * For everyone else we answer "404 Not Found" (not "403 Forbidden"), so nobody can even
 * find out that a trip with that number exists.
 * (Public shared trips do not use this policy: they are opened with their secret token.)
 */
class TripPolicy
{
    public function view(User $user, Trip $trip): Response
    {
        return $this->ownerOnly($user, $trip);
    }

    public function update(User $user, Trip $trip): Response
    {
        return $this->ownerOnly($user, $trip);
    }

    public function delete(User $user, Trip $trip): Response
    {
        return $this->ownerOnly($user, $trip);
    }

    private function ownerOnly(User $user, Trip $trip): Response
    {
        return $user->id === $trip->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
