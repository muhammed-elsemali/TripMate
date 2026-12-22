<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Area;
use App\Enums\Category;
use App\Enums\PriceLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlaceRequest;
use App\Models\AdminAction;
use App\Models\Place;
use App\Models\Trip;
use App\Services\TransportGraphBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin: places. When coordinates change (or a place is created), its walking links to hubs
 * and to other places are recomputed with TransportGraphBuilder — the same rules as the seeder.
 */
class PlaceController extends Controller
{
    public function __construct(private TransportGraphBuilder $graph) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        return view('admin.places.index', [
            'places' => Place::query()
                ->when($q !== '', fn ($query) => $query->search($q))
                ->orderBy('name_en')->get(),
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.places.form', $this->formData(new Place([
            'visit_minutes' => 60, 'price_level' => PriceLevel::Low, 'lat' => 41.0082, 'lng' => 28.9784,
        ])));
    }

    public function store(PlaceRequest $request): RedirectResponse
    {
        $place = Place::create($request->placeData());
        $links = $this->graph->rebuildPlace($place);

        AdminAction::record('create', 'place', $place->id, "{$place->name_en} ({$place->slug})");

        return redirect()->route('admin.places.edit', $place)
            ->with('status', "Place created. Walking links computed: {$links['hubs']} to stations, {$links['walks']} to other places.");
    }

    public function edit(Place $place): View
    {
        return view('admin.places.form', $this->formData($place) + [
            'tripsUsingIt' => $this->tripsUsing($place),
        ]);
    }

    public function update(PlaceRequest $request, Place $place): RedirectResponse
    {
        $place->fill($request->placeData());
        $changed = array_keys($place->getDirty());
        $moved = $place->isDirty('lat') || $place->isDirty('lng');
        $place->save();

        $message = 'Place saved.';
        if ($moved) {
            $links = $this->graph->rebuildPlace($place);
            $message .= " Coordinates changed: walking links recomputed ({$links['hubs']} to stations, {$links['walks']} to other places).";
        }

        AdminAction::record('update', 'place', $place->id,
            "{$place->name_en}: ".($changed ? implode(', ', $changed) : 'no changes'));

        return redirect()->route('admin.places.edit', $place)->with('status', $message);
    }

    /** "Mark as verified today": the public page then shows "Last checked: <date>". */
    public function verify(Place $place): RedirectResponse
    {
        $place->forceFill(['last_verified_at' => now()])->save();
        AdminAction::record('verify', 'place', $place->id, $place->name_en);

        return back()->with('status', "{$place->name_en} marked as verified today.");
    }

    /**
     * Delete. Saved trips keep their own copy (snapshot) of the place, so they do not break;
     * only the link from those trips to this place's page will show "not found".
     */
    public function destroy(Place $place): RedirectResponse
    {
        $trips = $this->tripsUsing($place);
        $name = $place->name_en;
        $id = $place->id;

        $place->delete(); // its walking links are removed too (database cascade)

        AdminAction::record('delete', 'place', $id, "{$name} (in {$trips} saved trips)");

        return redirect()->route('admin.places.index')->with('status',
            "{$name} deleted. {$trips} saved trip(s) keep their copy; their link to this place now shows \"not found\".");
    }

    /** How many saved trips contain this place (in their snapshot). */
    private function tripsUsing(Place $place): int
    {
        return Trip::where('plan', 'like', '%"slug":"'.$place->slug.'"%')->count();
    }

    private function formData(Place $place): array
    {
        return [
            'place' => $place,
            'categories' => Category::cases(),
            'areas' => Area::cases(),
            'priceLevels' => PriceLevel::cases(),
            'bounds' => [PlaceRequest::LAT_MIN, PlaceRequest::LAT_MAX, PlaceRequest::LNG_MIN, PlaceRequest::LNG_MAX],
        ];
    }
}
