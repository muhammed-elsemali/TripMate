<?php

namespace App\Http\Controllers;

use App\Http\Requests\AirportTripRequest;
use App\Models\Hub;
use App\Services\AirportTrips;
use App\Services\Trips\StartPoint;
use Illuminate\View\View;

/**
 * Airports: "I just landed", "Going to the airport" and the short arrival guide.
 * The forms are GET forms, so every result has its own address and can be shared.
 */
class AirportController extends Controller
{
    /** GET /airport/arrive — from the airport to a place or an area. */
    public function arrive(AirportTripRequest $request, AirportTrips $trips): View
    {
        return $this->page('airport.arrive', $request, $trips, toAirport: false);
    }

    /** GET /airport/depart — from a place or an area to the airport, with an optional "leave by". */
    public function depart(AirportTripRequest $request, AirportTrips $trips): View
    {
        return $this->page('airport.depart', $request, $trips, toAirport: true);
    }

    /** GET /airport/guide — what to do after landing (works offline once opened). */
    public function guide(): View
    {
        return view('airport.guide', ['airports' => Hub::airports()->orderBy('iata')->get()]);
    }

    private function page(string $view, AirportTripRequest $request, AirportTrips $trips, bool $toAirport): View
    {
        // The place box: the URL, else the logged-in user's base.
        $base = $request->user()?->baseStart();
        $usingBase = $request->query('place') === null && $base !== null;

        $data = [
            'usingBase' => $usingBase,
            'airports' => Hub::airports()->orderBy('iata')->get(),
            'places' => StartPoint::options(withAirports: false),
            'submitted' => false,
            'values' => [
                'airport' => $request->query('airport', 'IST'),
                'place' => $usingBase ? $base->name() : $request->query('place'),
                'luggage' => $request->boolean('luggage'),
                'flight' => $request->query('flight'),
                'buffer' => $request->query('buffer', AirportTrips::DEFAULT_BUFFER_MINUTES / 60),
            ],
        ];

        if (! $request->isSubmitted()) {
            return view($view, $data);
        }

        $airport = $request->airport();
        $place = $request->place();
        $options = $trips->options($airport, $place, $toAirport, $request->luggage());

        $leaveBy = null;
        if ($toAirport && $request->validated('flight') && $options !== []) {
            $leaveBy = AirportTrips::leaveBy($request->validated('flight'), $request->bufferMinutes(), $options[0]['route']->totalMinutes);
        }

        return view($view, array_merge($data, [
            'submitted' => true,
            'airport' => $airport,
            'place' => $place,
            'options' => $options,
            'leaveBy' => $leaveBy,
            'bufferMinutes' => $request->bufferMinutes(),
        ]));
    }
}
