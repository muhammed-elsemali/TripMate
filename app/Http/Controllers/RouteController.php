<?php

namespace App\Http\Controllers;

use App\Enums\RoutePreference;
use App\Http\Requests\QuickRouteRequest;
use App\Services\RoutePlanner;
use App\Services\Trips\StartPoint;
use App\Support\LeaveBy;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Quick route: from A to B with one preference, and an optional "arrive by".
 * GET form, so every result has its own address and can be shared.
 */
class RouteController extends Controller
{
    /** GET /route */
    public function show(QuickRouteRequest $request, RoutePlanner $planner): View|RedirectResponse
    {
        $user = $request->user();
        $base = $user?->baseStart();

        // The start box: the URL, then old input (after an error), then the user's base.
        $fromInput = $request->query('from', old('from'));
        $usingBase = $fromInput === null && $base !== null;
        $from = StartPoint::resolve($fromInput) ?? ($usingBase ? $base : null);
        $to = StartPoint::resolve($request->query('to', old('to')));

        $data = [
            'options' => StartPoint::options(),
            'preferences' => RoutePreference::cases(),
            'usingBase' => $usingBase,
            'submitted' => false,
            'values' => [
                'from' => $from?->name() ?? $fromInput,
                'to' => $to?->name() ?? $request->query('to', old('to')),
                'pref' => $request->query('pref', old('pref', ($user?->defaultPreference() ?? RoutePreference::Fastest)->value)),
                'arrive' => $request->query('arrive', old('arrive')),
            ],
        ];

        if (! $request->isSubmitted()) {
            return view('route.show', $data);
        }

        // A typed name ("آيا صوفيا") becomes the short code ("place:ayasofya"), so the link is clean to share.
        if (! $request->hasCanonicalEnds()) {
            return redirect()->route('route.show', $request->canonicalQuery());
        }

        $from = $request->fromPoint();
        $to = $request->toPoint();
        $preference = $request->preference();
        $route = $planner->planBetween($from->graphKey, $to->graphKey, $preference);

        $leaveBy = null;
        if ($route && $request->validated('arrive')) {
            $leaveBy = LeaveBy::calculate($request->validated('arrive'), $route->totalMinutes);
        }

        return view('route.show', array_merge($data, [
            'submitted' => true,
            'from' => $from,
            'to' => $to,
            'chosenPreference' => $preference,
            'route' => $route,
            'leaveBy' => $leaveBy,
            'mapsUrl' => StartPoint::mapsDirectionsUrl($from, $to),
            'swapUrl' => route('route.show', array_merge($request->canonicalQuery(), ['from' => $to->code(), 'to' => $from->code()])),
        ]));
    }
}
