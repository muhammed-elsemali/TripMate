<?php

namespace App\Http\Controllers;

use App\Enums\Category;
use App\Http\Requests\IndexPlacesRequest;
use App\Models\Place;
use Illuminate\View\View;

class PlaceController extends Controller
{
    /** GET /places — list with search and filters. */
    public function index(IndexPlacesRequest $request): View
    {
        $filters = $request->filters();

        $places = Place::query()
            ->search($filters['q'])
            ->filter($filters)
            ->orderByDesc('featured')
            ->orderByName()
            ->get();

        return view('places.index', [
            'places' => $places,
            'filters' => $filters,
            'categories' => Category::cases(),
            'hasFilters' => $filters['q'] !== '' || $filters['category'] || $filters['family'] || $filters['free'] || $filters['indoor'],
        ]);
    }

    /** GET /places/{slug} — one place. An unknown slug automatically gives a 404 page. */
    public function show(Place $place): View
    {
        // A few other places in the same district, for "Nearby".
        $nearby = Place::query()
            ->where('area', $place->area)
            ->whereKeyNot($place->getKey())
            ->orderByDesc('featured')
            ->limit(3)
            ->get();

        return view('places.show', compact('place', 'nearby'));
    }
}
