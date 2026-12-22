<?php

namespace App\Http\Controllers;

use App\Enums\RoutePreference;
use App\Http\Requests\PlanTripRequest;
use App\Services\TripBuilder;
use App\Services\Trips\StartPoint;
use App\Services\Trips\TripSnapshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    /** GET /plan — the form. Values in the URL (e.g. from "Change plan") fill the form. */
    public function create(Request $request): View
    {
        $fromInput = old('from', $request->query('from'));
        $base = $request->user()?->baseStart();
        $usingBase = $fromInput === null && $base !== null;
        $start = $usingBase ? $base : StartPoint::resolve($fromInput);

        return view('plan.create', [
            'options' => StartPoint::options(),
            'moods' => config('moods'),
            'preferences' => RoutePreference::cases(),
            'usingBase' => $usingBase,
            'values' => [
                // the visible text in the "where are you" box
                'from' => $start?->name() ?? $fromInput,
                'mood' => old('mood', $request->query('mood')),
                'time' => old('time', $request->query('time', 'half')),
                'pref' => old('pref', $request->query('pref', ($request->user()?->defaultPreference() ?? RoutePreference::Fastest)->value)),
                'start' => old('start', $request->query('start', config('tripmate.trip.default_start'))),
            ],
        ]);
    }

    /** GET /plan/result?... — build and show the plan. */
    public function result(PlanTripRequest $request, TripBuilder $builder): View|RedirectResponse
    {
        $options = $request->toOptions();

        // A typed name ("آيا صوفيا") becomes the short code ("place:ayasofya"), so the link is clean to share.
        if (! $request->hasCanonicalStart()) {
            return redirect()->route('plan.result', $options->toQuery());
        }

        $plan = $builder->build($options); // null = no plan possible

        return view('plan.result', [
            'options' => $options,
            'plan' => $plan,
            'snapshot' => $plan ? TripSnapshot::fromPlan($plan) : null,
        ]);
    }
}
