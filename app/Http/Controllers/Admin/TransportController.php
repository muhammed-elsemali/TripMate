<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hub;
use App\Models\Link;
use App\Models\PlaceHub;
use Illuminate\View\View;

/**
 * Admin: the transport graph, READ-ONLY on purpose.
 * The graph comes from database/seeders/data/transport.php; editing it here is a later stage.
 */
class TransportController extends Controller
{
    public function __invoke(): View
    {
        $links = Link::with('fromHub', 'toHub')->get();
        $airports = Hub::airports()->orderBy('iata')->get();

        return view('admin.transport', [
            // Airports are start/end points only; show them with every link that touches them.
            'airports' => $airports->map(fn (Hub $airport) => [
                'hub' => $airport,
                'links' => $links->filter(fn ($l) => $l->from_hub_id === $airport->id || $l->to_hub_id === $airport->id)->values(),
            ]),
            'hubs' => Hub::withCount(['outgoingLinks', 'incomingLinks'])->orderBy('name_tr')->get(),
            'lines' => $links->where('mode.value', '!=', 'walk')->groupBy('line_label')->sortKeys(),
            'walks' => $links->where('mode.value', 'walk')->sortBy(fn ($l) => $l->fromHub->name_tr),
            'access' => PlaceHub::with('place', 'hub')->get()->sortBy(fn ($a) => $a->place->name_en),
        ]);
    }
}
