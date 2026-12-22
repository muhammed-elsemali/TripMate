<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use Illuminate\View\View;

/**
 * GET /t/{token} — a shared trip, read-only, no login.
 * Wrong token or sharing turned off → 404 (styled, in the visitor's language).
 * The page never shows who owns the trip.
 */
class PublicTripController extends Controller
{
    public function __invoke(string $token): View
    {
        $trip = Trip::query()
            ->where('is_shared', true)
            ->where('public_token', $token)
            ->first();

        abort_if($trip === null, 404);

        return view('trips.public', ['trip' => $trip]);
    }
}
