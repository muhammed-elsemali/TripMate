<?php

namespace App\Http\Controllers;

use App\Enums\TravelerType;
use App\Models\Guide;
use App\Models\Phrase;
use App\Models\Place;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * GET / — home page with 6 featured places and the real number of places and phrases.
     * "Start here" cards: the plan screen, the student guide and the business guide. The logged-in user's
     * traveller type decides which comes first (visitor → plan, student → student guide, business →
     * business guide). Nothing is hidden from anybody.
     */
    public function __invoke(Request $request): View
    {
        $featured = Place::query()
            ->where('featured', true)
            ->orderByName()
            ->limit(6)
            ->get();

        // The two numbers on the hero, in one query. They are always the real database counts.
        $counts = Place::query()->toBase()
            ->selectRaw('count(*) as places')
            ->selectSub(Phrase::query()->toBase()->selectRaw('count(*)'), 'phrases')
            ->first();

        $user = $request->user();
        $type = $user?->traveler_type;
        $guides = Guide::whereIn('slug', ['student', 'business'])->get()->keyBy('slug');
        $student = $guides->get('student');
        $business = $guides->get('business');

        $cards = collect([
            ['key' => TravelerType::Visitor, 'icon' => 'calendar', 'title' => __('Plan your day'), 'text' => __('Pick a mood and a time. We build the day.'), 'url' => route('plan.create')],
            ['key' => TravelerType::Student, 'icon' => 'academic', 'title' => $student?->t('title') ?? __('Student guide'), 'text' => $student?->t('summary') ?? '', 'url' => $student ? route('guides.show', $student) : route('guides.index')],
            ['key' => TravelerType::Business, 'icon' => 'briefcase', 'title' => $business?->t('title') ?? __('Business travel guide'), 'text' => $business?->t('summary') ?? '', 'url' => $business ? route('guides.show', $business) : route('guides.index')],
        ])->sortBy(fn ($card) => $type === $card['key'] ? 0 : 1, SORT_REGULAR)->values();

        return view('home', [
            'featured' => $featured,
            'placeCount' => (int) $counts->places,
            'phraseCount' => (int) $counts->phrases,
            'startCards' => $cards,
            'type' => $type,
            'showBaseNudge' => $user !== null && $user->baseStart() === null,
            'askType' => $user !== null && $type === null,
        ]);
    }
}
