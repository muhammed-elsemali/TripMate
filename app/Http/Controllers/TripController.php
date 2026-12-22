<?php

namespace App\Http\Controllers;

use App\Http\Requests\RenameTripRequest;
use App\Http\Requests\SaveTripRequest;
use App\Http\Requests\ShareTripRequest;
use App\Models\Trip;
use App\Services\TripSaver;
use App\Services\Trips\TripOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * My trips: save, list, show, rename, share, delete.
 * Every action on a trip checks TripPolicy: other users get a 404.
 */
class TripController extends Controller
{
    /** GET /trips */
    public function index(Request $request): View
    {
        return view('trips.index', ['trips' => $request->user()->trips()->get()]);
    }

    /**
     * POST /trips — "Save trip" on /plan/result.
     * Guests: we remember the plan, send them to log in, and save it right after (see resume()).
     */
    public function store(SaveTripRequest $request, TripSaver $saver): RedirectResponse
    {
        $options = $request->toOptions();

        if (! $request->user()) {
            $request->session()->put('pending_trip', $options->toQuery());
            $request->session()->put('url.intended', route('trips.resume'));

            return redirect()->route('login')
                ->with('status', __('Log in or create an account, and we will save your trip.'));
        }

        return $this->saveAndRedirect($request, $options, $saver);
    }

    /** GET /trips/resume — right after login/register: save the plan the guest wanted to save. */
    public function resume(Request $request, TripSaver $saver): RedirectResponse
    {
        $query = $request->session()->pull('pending_trip');
        $options = is_array($query) ? TripOptions::fromQuery($query) : null;

        if (! $options) {
            return redirect()->route('trips.index');
        }

        return $this->saveAndRedirect($request, $options, $saver);
    }

    private function saveAndRedirect(Request $request, TripOptions $options, TripSaver $saver): RedirectResponse
    {
        $result = $saver->save($request->user(), $options);
        $backToPlan = route('plan.result', $options->toQuery());

        return match ($result['status']) {
            'created' => redirect()->route('trips.show', $result['trip'])->with('status', __('Trip saved. You can find it in My trips.')),
            'duplicate' => redirect()->route('trips.show', $result['trip'])->with('status', __('This trip is already saved.')),
            'limit' => redirect($backToPlan)->with('error', __('You have :max saved trips, the maximum. Delete an old trip to save a new one.', ['max' => config('tripmate.trips.max_per_user')])),
            default => redirect($backToPlan)->with('error', __('This plan cannot be built any more. Please plan again.')),
        };
    }

    /** GET /trips/{trip} */
    public function show(Trip $trip): View
    {
        Gate::authorize('view', $trip);

        return view('trips.show', [
            'trip' => $trip,
            'planAgainUrl' => route('plan.result', $trip->query),
        ]);
    }

    /** PATCH /trips/{trip} — rename */
    public function update(RenameTripRequest $request, Trip $trip): RedirectResponse
    {
        $trip->update(['title' => $request->validated('title')]);

        return redirect()->route('trips.show', $trip)->with('status', __('Trip renamed.'));
    }

    /** PATCH /trips/{trip}/share — public link on/off */
    public function share(ShareTripRequest $request, Trip $trip): RedirectResponse
    {
        $shared = $request->boolean('shared');
        $trip->setShared($shared);

        return redirect()->route('trips.show', $trip)->with('status',
            $shared ? __('Sharing is on. Anyone with the link can see this trip.') : __('Sharing is off. The old link no longer works.'));
    }

    /** DELETE /trips/{trip} */
    public function destroy(Trip $trip): RedirectResponse
    {
        Gate::authorize('delete', $trip);
        $trip->delete();

        return redirect()->route('trips.index')->with('status', __('Trip deleted.'));
    }
}
