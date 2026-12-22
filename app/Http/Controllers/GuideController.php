<?php

namespace App\Http\Controllers;

use App\Models\Guide;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Guides for students, business travellers and visitors. Works offline once opened (public/sw.js).
 */
class GuideController extends Controller
{
    /** GET /guides — one card per guide; the logged-in user's own audience comes first. */
    public function index(Request $request): View
    {
        $type = $request->user()?->traveler_type;
        $guides = Guide::orderBy('sort')->get()
            ->sortBy(fn (Guide $guide) => $type && $guide->audience === $type ? -1 : $guide->sort)
            ->values();

        return view('guides.index', ['guides' => $guides, 'type' => $type]);
    }

    /** GET /guides/{slug} */
    public function show(Guide $guide): View
    {
        $guide->load('items');

        return view('guides.show', [
            'guide' => $guide,
            'others' => Guide::where('id', '!=', $guide->id)->orderBy('sort')->get(),
        ]);
    }
}
