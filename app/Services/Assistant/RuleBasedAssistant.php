<?php

namespace App\Services\Assistant;

use App\Contracts\AssistantInterface;
use App\Enums\RoutePreference;
use App\Models\Hub;
use App\Models\Link;
use App\Models\Phrase;
use App\Models\Place;
use App\Services\RoutePlanner;
use App\Services\Routing\Graph;
use App\Services\Routing\Leg;
use App\Services\Routing\Route;
use App\Services\TripBuilder;
use App\Support\Duration;
use App\Support\Fare;
use Illuminate\Support\Facades\App;

/**
 * The TripMate assistant, built only from rules and OUR data. No external AI.
 *
 * HOW IT WORKS
 * 1. TextMatcher simplifies the message (letters, vowel marks, prefixes) and checks keywords
 *    from config/assistant.php — in all three languages, whatever the app language is.
 * 2. EntityFinder finds our places and stations named in the message.
 * 3. We try the intents in a fixed order (the first one that fits answers):
 *       phrase → airport → fare → hours → route → plan → recommend → place_info → greeting/thanks/help → fallback
 *    (order matters: "how do I say thank you" is a phrase question, not a "thanks").
 * 4. Every fact in the answer comes from the database, the RoutePlanner or the config.
 *    When we do not know, we say so (fallback) — we never guess.
 *
 * $context remembers the last place and the last start point, so
 * "and how do I get there?" works after talking about a place.
 */
class RuleBasedAssistant implements AssistantInterface
{
    private TextMatcher $m;

    private array $context = [];

    public function __construct(
        private RoutePlanner $planner,
        private TripBuilder $tripBuilder,
        private EntityFinder $finder,
    ) {}

    public function reply(string $message, string $locale, array $context = []): AssistantReply
    {
        $previousLocale = App::getLocale();
        App::setLocale(in_array($locale, ['ar', 'tr', 'en'], true) ? $locale : 'ar');

        try {
            $this->m = new TextMatcher($message);
            $this->context = $context;
            $entities = $this->finder->find($this->m);
            $kw = fn (string $intent) => $this->m->hasAny(config("assistant.intents.{$intent}", []));

            // "From my base" / "من سكني" / "evimden": the saved base becomes the start.
            $usesBase = $this->m->hasAny(config('assistant.my_base', []));
            if ($usesBase) {
                if (($context['base'] ?? null) === null) {
                    return $this->noBase();
                }
                $entities = $this->withBase($entities, $context['base']);
            }

            return match (true) {
                $kw('phrase') => $this->phrase(),
                $this->airportMentioned($message, $entities) => $this->airport($message, $entities),
                $kw('fare') => $this->fare(),
                $kw('hours') => $this->hours($entities),
                $usesBase || $kw('route') || count($entities) >= 2 || ($this->m->hasAny(config('assistant.there')) && $entities === [])
                    || $this->isRouteFollowUp($entities) => $this->route($entities),
                $kw('plan') => $this->plan($entities),
                $kw('recommend') || ($this->mood() !== null && $entities === []) => $this->recommend(),
                $entities !== [] => $this->placeInfo($entities[0]),
                $kw('thanks') => $this->simple('thanks', __('You are welcome! Ask me anything else about Istanbul.')),
                $kw('greeting') => $this->simple('greeting', __('Hello! I can suggest places, find routes, plan a day and help with Turkish phrases.')),
                $kw('help') => $this->simple('help', __('I answer from TripMate data: places, routes between them, day plans and Turkish phrases. I do not know opening hours or exact prices.')),
                default => $this->fallback(),
            };
        } finally {
            App::setLocale($previousLocale);
        }
    }

    // ===================================================================
    // Intents
    // ===================================================================

    /** "How do I say thank you?" → up to 3 phrases from our list. */
    private function phrase(): AssistantReply
    {
        $config = config('assistant');
        $query = $this->m->without(array_merge(
            ...array_values($config['intents']['phrase']),
            ...array_values($config['stopwords'] ?? [])
        ));
        $words = array_filter(explode(' ', $query), fn ($w) => mb_strlen($w) >= 3);

        $scored = Phrase::all()
            ->map(fn (Phrase $p) => ['phrase' => $p, 'score' => $this->score($words, TextMatcher::canon($p->text_tr.' '.$p->text_ar.' '.$p->text_en))])
            ->filter(fn ($row) => $row['score'] > 0);
        // Only the best matches ("the bill please" → "Hesap, lütfen.", not every phrase with "please").
        $top = $scored->max('score');
        $scored = $scored->where('score', $top)->take($config['max_phrases'])->pluck('phrase');

        if ($scored->isEmpty()) {
            return new AssistantReply(
                __('I could not find that sentence in our phrase list. You can browse all travel phrases.'),
                [$this->linkCard(__('Open Travel phrases'), route('phrases.index'), 'chat')],
                $this->defaultSuggestions(), 'phrase', 0.4, $this->context,
            );
        }

        return new AssistantReply(
            __('Here is how to say it in Turkish:'),
            $scored->map(fn (Phrase $p) => [
                'type' => 'phrase',
                'slug' => $p->slug,
                'tr' => $p->text_tr,
                'meaning' => $p->meaning(),
                'pronunciation' => $p->pronunciation(),
                'show_url' => route('phrases.index').'#show-'.$p->slug,
            ])->values()->all(),
            [__('How do I say the bill, please?'), __('How do I say where is the toilet?')],
            'phrase', 0.9, $this->context,
        );
    }

    /** Ticket prices: only a checked fare from config, otherwise an honest "prices change". */
    private function fare(): AssistantReply
    {
        $fare = config('tripmate.fare_try');
        $checked = config('tripmate.fare_verified_at');

        $text = ($fare !== null && $checked)
            ? __('One normal ride costs about :amount TL (checked on :date). In our estimates a ferry counts as 1.5 rides. Prices can change.', [
                'amount' => rtrim(rtrim(number_format((float) $fare, 2, '.', ''), '0'), '.'),
                'date' => $checked,
            ])
            : __('Ticket prices change often, so TripMate does not show prices in lira. We compare routes with "fare units" (1 normal ride = 1, a ferry = 1.5). Please check the current fare with the official Istanbulkart or Istanbul public transport sources.');

        return new AssistantReply($text, [], [__('Where can I buy an Istanbulkart?'), __('How do I go from Taksim to Galata Tower?')], 'fare', 0.9, $this->context);
    }

    /** Opening hours: we do not check them, and we say so. */
    private function hours(array $entities): AssistantReply
    {
        $place = $this->firstPlace($entities) ?? $this->lastPlace();
        $text = $place
            ? __('TripMate does not check opening days or hours, so I cannot tell if :place is open. Please check its official website or Google Maps before you go.', ['place' => $place->t('name')])
            : __('TripMate does not check opening days or hours. Please check the official website or Google Maps before you go.');

        $cards = $place ? [$this->placeCard($place)] : [];
        if ($place) {
            $this->remember($place);
        }

        return new AssistantReply($text, $cards, $this->defaultSuggestions(), 'hours', 0.9, $this->context);
    }

    /** "How do I go from X to Y?" → RoutePlanner. */
    private function route(array $entities): AssistantReply
    {
        $preference = $this->preference();

        [$from, $to] = $this->routeEnds($entities);

        if ($to === null) {
            return new AssistantReply(
                __('Where do you want to go? For example: How do I go from Taksim to Galata Tower?'),
                [], $this->defaultSuggestions(), 'route', 0.4, $this->context,
            );
        }
        if ($from === null) {
            $toName = $to['name'];
            $starts = Hub::whereIn('slug', ['taksim', 'sultanahmet', 'kadikoy'])->get()->reject(fn ($h) => 'hub:'.$h->slug === $to['code']);

            return new AssistantReply(
                __('From where do you start? Tell me, for example: How do I go from Taksim to :place?', ['place' => $toName]),
                [], $starts->map(fn ($h) => __('How do I go from :from to :to?', ['from' => $h->t('name'), 'to' => $toName]))->values()->all(),
                'route', 0.5, $this->context + ['last_place' => $to['code']],
            );
        }

        $route = $this->planner->planBetween($from['key'], $to['key'], $preference);
        $this->context['last_origin'] = $from['code'];
        $this->context['last_place'] = $to['code'];

        if ($route === null) {
            return new AssistantReply(
                __('I could not find a route between :from and :to in our network.', ['from' => $from['name'], 'to' => $to['name']]),
                [], $this->defaultSuggestions(), 'route', 0.6, $this->context,
            );
        }

        $lines = collect($route->rides())->map(fn (Leg $leg) => $leg->title())->unique()->values()->all();
        $text = __('From :from to :to: about :time (walking :walk), :changes.', [
            'from' => $from['name'],
            'to' => $to['name'],
            'time' => Duration::format($route->totalMinutes),
            'walk' => Duration::format($route->walkingMinutes),
            'changes' => trans_choice(':count changes', $route->transfers),
        ]);
        if ($lines) {
            $text .= ' '.__('Lines: :lines.', ['lines' => implode(', ', $lines)]);
        }

        $card = $this->routeCard($route, $from['name'], $to['name'], $to['code']);

        return new AssistantReply($text, [$card], [
            __('Is there a cheaper way?'),
            __('Is there a way with less walking?'),
            __('Is it open now?'),
        ], 'route', 0.9, $this->context);
    }

    /**
     * Airports: "How do I get from the airport to the city centre?", "صبيحة إلى قاضي كوي",
     * "Taksim'den havalimanına". Answers come from RoutePlanner; no prices, no timetables.
     */
    private function airport(string $message, array $entities): AssistantReply
    {
        $airports = Hub::airports()->orderBy('iata')->get()->keyBy('slug');
        $named = $this->namedAirports($message, $entities);
        $chosen = $named === [] ? $airports->values()->all() : array_map(fn ($slug) => $airports[$slug], $named);

        // The other end: the first place/station that is not an airport; else Taksim ("the city centre").
        $other = collect($entities)->first(fn ($e) => ! ($e['type'] === 'hub' && $e['model']->isAirport()));
        $defaulted = $other === null;
        $otherCode = $other['code'] ?? 'hub:taksim';
        $otherKey = $this->graphKey($otherCode);
        $otherName = $this->nameOf($otherCode);

        $toAirport = $this->m->hasAny(config('assistant.airport.to', [])) || ($other !== null && $other['is_start']);
        $preference = $this->preference();

        $cards = [];
        $sentences = [];
        foreach (array_slice($chosen, 0, 2) as $airport) {
            $airportKey = Graph::hubKey($airport);
            $route = $toAirport
                ? $this->planner->planBetween($otherKey, $airportKey, $preference)
                : $this->planner->planBetween($airportKey, $otherKey, $preference);
            if ($route === null) {
                continue;
            }
            [$fromName, $toName] = $toAirport ? [$otherName, $airport->t('name')] : [$airport->t('name'), $otherName];
            $lines = collect($route->rides())->map(fn (Leg $leg) => $leg->title())->unique()->values()->all();
            $sentences[] = __('From :from to :to: about :time, :changes (:lines).', [
                'from' => $fromName, 'to' => $toName,
                'time' => Duration::format($route->totalMinutes),
                'changes' => trans_choice(':count changes', $route->transfers),
                'lines' => implode(', ', $lines),
            ]);
            $cards[] = $this->routeCard($route, $fromName, $toName, $toAirport ? 'hub:'.$airport->slug : $otherCode);
        }

        if ($cards === []) {
            return new AssistantReply(__('I could not find a way in our network. Please use a taxi.'), [], $this->defaultSuggestions(), 'airport', 0.6, $this->context);
        }

        $intro = [];
        if ($named === []) {
            $intro[] = __('Istanbul has two airports, so here are both: Istanbul Airport (IST) and Sabiha Gökçen (SAW).');
        }
        if ($defaulted) {
            $intro[] = __('I used Taksim as the city centre. Tell me your place for a better answer.');
        }
        $text = trim(implode(' ', [...$intro, ...$sentences]).' '.__('Times are approximate and do not include waiting.'));

        $page = $toAirport ? 'airport.depart' : 'airport.arrive';
        $query = ['airport' => $chosen[0]->iata, 'place' => $otherCode, 'luggage' => $preference === RoutePreference::FewestTransfers ? 1 : null];
        $cards[] = $this->linkCard($toAirport ? __('Going to the airport') : __('I just landed: show me the ways'), route($page, array_filter($query)), 'plane');
        $cards[] = $this->linkCard(__('Arrival guide'), route('airport.guide'), 'info');

        $this->context['last_place'] = $otherCode;

        return new AssistantReply($text, $cards, [
            __('I have heavy luggage'),
            __('How do I say "Where is the taxi rank?"'),
        ], 'airport', 0.9, $this->context);
    }

    /** "From my base", but no base: explain how to set it (log in first, or save it in My account). */
    private function noBase(): AssistantReply
    {
        $loggedIn = (bool) ($this->context['logged_in'] ?? false);

        return new AssistantReply(
            $loggedIn
                ? __('You have not saved a base yet. Save your hotel area, dorm, university or office in My account, then ask again.')
                : __('Log in and save your base (hotel area, dorm, university or office) in My account. Then I can start from there.'),
            [$loggedIn
                ? $this->linkCard(__('Save my base'), route('account.show').'#base', 'home')
                : $this->linkCard(__('Log in'), route('login'), 'user')],
            $this->defaultSuggestions(), 'base', 0.8, $this->context,
        );
    }

    /** Put the base first as the START of the trip (and drop it if it was also found by name). */
    private function withBase(array $entities, string $code): array
    {
        [$type, $slug] = explode(':', $code, 2);
        $model = $type === 'place' ? Place::where('slug', $slug)->first() : Hub::where('slug', $slug)->first();
        if ($model === null) {
            return $entities;
        }
        $entities = array_values(array_filter($entities, fn ($e) => $e['code'] !== $code));
        foreach ($entities as &$entity) {
            $entity['is_start'] = false;
        }

        return [['code' => $code, 'type' => $type, 'model' => $model, 'position' => -1, 'is_start' => true], ...$entities];
    }

    /** True when the message is about an airport (a word for airport, an airport name, or IST / SAW). */
    private function airportMentioned(string $message, array $entities): bool
    {
        return $this->m->hasAny(config('assistant.airport.any', [])) || $this->namedAirports($message, $entities) !== [];
    }

    /** Slugs of the airports named in the message (IST / SAW only in capitals: "I saw" is not an airport). */
    private function namedAirports(string $message, array $entities): array
    {
        $slugs = [];
        foreach (['istanbul-airport', 'sabiha-gokcen-airport'] as $slug) {
            if ($this->m->hasAny(config("assistant.airport.{$slug}", []))) {
                $slugs[] = $slug;
            }
        }
        foreach ($entities as $entity) {
            if ($entity['type'] === 'hub' && $entity['model']->isAirport()) {
                $slugs[] = $entity['model']->slug;
            }
        }
        if (preg_match('/\bIST\b/', $message)) {
            $slugs[] = 'istanbul-airport';
        }
        if (preg_match('/\bSAW\b/', $message)) {
            $slugs[] = 'sabiha-gokcen-airport';
        }

        return array_values(array_unique($slugs));
    }

    /** Route preference words: luggage → fewest changes; cheap; less walking; otherwise fastest. */
    private function preference(): RoutePreference
    {
        return match (true) {
            $this->m->hasAny(config('assistant.preferences.fewest_transfers', [])) => RoutePreference::FewestTransfers,
            $this->m->hasAny(config('assistant.preferences.cheapest')) => RoutePreference::Cheapest,
            $this->m->hasAny(config('assistant.preferences.least_walking')) => RoutePreference::LeastWalking,
            default => RoutePreference::Fastest,
        };
    }

    /** The "route" card shown under an answer. */
    private function routeCard(Route $route, string $from, string $to, string $toCode): array
    {
        return [
            'type' => 'route',
            'from' => $from,
            'to' => $to,
            'preference' => $route->preference->label(),
            'minutes' => Duration::format($route->totalMinutes),
            'walking' => Duration::format($route->walkingMinutes),
            'transfers' => $route->transfers,
            'price' => Fare::label($route->fareUnits),
            'needs_check' => $route->needsCheck(),
            'legs' => array_map(fn (Leg $leg) => [
                'title' => $leg->title(),
                'icon' => $leg->mode->icon(),
                'walk' => $leg->isWalk(),
                'from' => $leg->from(),
                'to' => $leg->to(),
                'minutes' => Duration::format($leg->minutes),
            ], $route->legs),
            'driver_url' => route('driver.show', $toCode),
        ];
    }

    /** "Plan a history day from Taksim" → a link to /plan/result (we do not build a long plan in the chat). */
    private function plan(array $entities): AssistantReply
    {
        $mood = $this->mood();
        $duration = $this->m->hasAny(config('assistant.durations.full')) ? 'full' : 'half';
        $start = $entities[0]['code'] ?? ($this->context['last_place'] ?? null);
        $startName = $entities[0]['model']?->t('name') ?? ($start ? $this->nameOf($start) : null);

        if ($start && $mood) {
            $url = route('plan.result', ['from' => $start, 'mood' => $mood, 'time' => $duration, 'pref' => 'fastest', 'start' => config('tripmate.trip.default_start')]);
            $text = __('I can build a :mood plan (:duration) starting from :start. Open it here:', [
                'mood' => __("plan.moods.{$mood}.title"), 'duration' => __("plan.durations.{$duration}"), 'start' => $startName,
            ]);

            return new AssistantReply($text, [['type' => 'plan', 'label' => __('Open my plan'), 'url' => $url]], [], 'plan', 0.9, $this->context);
        }

        $query = array_filter(['from' => $start, 'mood' => $mood, 'time' => $duration]);

        return new AssistantReply(
            __('Tell me where you start and what you like, and I will build a plan. You can also use the Plan a trip page:'),
            [['type' => 'plan', 'label' => __('Plan a trip'), 'url' => route('plan.create', $query)]],
            [__('Plan a history day from Sultanahmet'), __('Plan a calm half day from Taksim')],
            'plan', 0.7, $this->context,
        );
    }

    /** "Where should I go for history?" → up to 3 places of that mood. */
    private function recommend(): AssistantReply
    {
        $mood = $this->mood();
        if ($mood === null) {
            return new AssistantReply(
                __('What do you feel like? Choose one:'),
                [], array_map(fn ($key) => __('Where should I go for :mood?', ['mood' => mb_strtolower(__("plan.moods.{$key}.title"))]), array_keys(config('moods'))),
                'recommend', 0.6, $this->context,
            );
        }

        $places = $this->tripBuilder->placesForMood($mood)
            ->orderByDesc('featured')->orderByName()
            ->limit(config('assistant.max_places'))->get();

        if ($places->isNotEmpty()) {
            $this->remember($places->first());
        }

        return new AssistantReply(
            __('Here are some :mood places:', ['mood' => __("plan.moods.{$mood}.title")]),
            $places->map(fn (Place $p) => $this->placeCard($p))->all(),
            [
                __('How do I get there?'),
                __('Plan a :mood half day from Sultanahmet', ['mood' => mb_strtolower(__("plan.moods.{$mood}.title"))]),
            ],
            'recommend', 0.85, $this->context,
        );
    }

    /** A place or a station named in the message → a short card. */
    private function placeInfo(array $entity): AssistantReply
    {
        if ($entity['type'] === 'place') {
            /** @var Place $place */
            $place = $entity['model'];
            $this->remember($place);

            return new AssistantReply(
                $place->t('name').' — '.$place->t('summary'),
                [$this->placeCard($place, withTip: true)],
                [
                    __('How do I go from :from to :to?', ['from' => Hub::where('slug', 'taksim')->first()?->t('name') ?? 'Taksim', 'to' => $place->t('name')]),
                    __('Is it open now?'),
                    __('Where should I go for :mood?', ['mood' => mb_strtolower(__('plan.moods.history.title'))]),
                ],
                'place_info', 0.85, $this->context,
            );
        }

        /** @var Hub $hub */
        $hub = $entity['model'];
        $this->context['last_place'] = 'hub:'.$hub->slug;
        $lines = Link::query()
            ->where(fn ($q) => $q->where('from_hub_id', $hub->id)->orWhere('to_hub_id', $hub->id))
            ->where('mode', '!=', 'walk')->get()
            ->map(fn (Link $l) => (new Leg($l->mode, $l->line_label, '', [], '', [], 0, 0))->title())
            ->unique()->values()->all();

        return new AssistantReply(
            __(':name is a stop in our network. Lines: :lines.', ['name' => $hub->t('name'), 'lines' => implode(', ', $lines) ?: '—']),
            [[
                'type' => 'hub',
                'name' => $hub->t('name'),
                'name_tr' => $hub->name_tr,
                'lines' => $lines,
                'driver_url' => route('driver.show', 'hub:'.$hub->slug),
                'maps_url' => 'https://www.google.com/maps/search/?api=1&query='.$hub->lat.','.$hub->lng,
            ]],
            $this->defaultSuggestions(), 'place_info', 0.75, $this->context,
        );
    }

    private function simple(string $intent, string $text): AssistantReply
    {
        return new AssistantReply($text, [], $this->defaultSuggestions(), $intent, 0.9, $this->context);
    }

    private function fallback(): AssistantReply
    {
        return new AssistantReply(
            __('Sorry, I do not know this one. I only answer from TripMate data, so I do not guess. Here is what I can do:'),
            [], $this->defaultSuggestions(), 'fallback', 0.0, $this->context,
        );
    }

    // ===================================================================
    // Helpers
    // ===================================================================

    /** "and with less walking?" right after a route question → the same route with another preference. */
    private function isRouteFollowUp(array $entities): bool
    {
        return $entities === []
            && isset($this->context['last_origin'], $this->context['last_place'])
            && ($this->m->hasAny(config('assistant.preferences.least_walking'))
                || $this->m->hasAny(config('assistant.preferences.cheapest')));
    }

    /** The start and end of a route: [from, to], each ['key', 'code', 'name'] or null. */
    private function routeEnds(array $entities): array
    {
        $point = fn (?string $code) => $code ? ['key' => $this->graphKey($code), 'code' => $code, 'name' => $this->nameOf($code)] : null;
        $codes = array_column($entities, 'code');
        $startIndex = array_search(true, array_column($entities, 'is_start'), true);

        if (count($entities) >= 2) {
            $fromIndex = $startIndex === false ? 0 : $startIndex;
            $toIndex = $fromIndex === 0 ? 1 : 0;

            return [$point($codes[$fromIndex]), $point($codes[$toIndex])];
        }

        $last = $this->context['last_place'] ?? null;
        $lastOrigin = $this->context['last_origin'] ?? null;

        if (count($entities) === 1) {
            // "from Taksim" + the place we talked about → Taksim → that place.
            if ($startIndex !== false) {
                return [$point($codes[0]), $last && $last !== $codes[0] ? $point($last) : null];
            }
            $from = $lastOrigin && $lastOrigin !== $codes[0] ? $lastOrigin : null;

            return [$point($from), $point($codes[0])];
        }

        // "How do I get there?" → there = the last place.
        $from = $lastOrigin && $lastOrigin !== $last ? $lastOrigin : null;

        return [$point($from), $point($last)];
    }

    private function graphKey(string $code): ?string
    {
        [$type, $slug] = explode(':', $code, 2);
        $model = $type === 'place' ? Place::where('slug', $slug)->first() : Hub::where('slug', $slug)->first();

        return $model ? ($type === 'place' ? Graph::placeKey($model) : Graph::hubKey($model)) : null;
    }

    private function nameOf(string $code): string
    {
        [$type, $slug] = explode(':', $code, 2);
        $model = $type === 'place' ? Place::where('slug', $slug)->first() : Hub::where('slug', $slug)->first();

        return $model ? (string) $model->t('name') : $slug;
    }

    /** The mood named in the message (config/assistant.php → moods), or null. */
    private function mood(): ?string
    {
        foreach (config('assistant.moods') as $mood => $words) {
            if ($this->m->hasAny($words)) {
                return $mood;
            }
        }

        return null;
    }

    private function firstPlace(array $entities): ?Place
    {
        foreach ($entities as $entity) {
            if ($entity['type'] === 'place') {
                return $entity['model'];
            }
        }

        return null;
    }

    private function lastPlace(): ?Place
    {
        $last = $this->context['last_place'] ?? '';

        return str_starts_with($last, 'place:') ? Place::where('slug', substr($last, 6))->first() : null;
    }

    private function remember(Place $place): void
    {
        $this->context['last_place'] = 'place:'.$place->slug;
    }

    private function score(array $words, string $haystack): int
    {
        $tokens = explode(' ', $haystack);

        return count(array_filter($words, fn ($w) => in_array($w, $tokens, true)
            || collect($tokens)->contains(fn ($t) => mb_strlen($w) >= 4 && str_starts_with($t, $w))));
    }

    private function placeCard(Place $place, bool $withTip = false): array
    {
        return [
            'type' => 'place',
            'slug' => $place->slug,
            'category' => $place->category->value,
            'name' => $place->t('name'),
            'name_tr' => $place->name_tr,
            'summary' => $place->t('summary'),
            'tip' => $withTip ? $place->t('tip') : null,
            'district' => $place->area->label(),
            'category_label' => $place->category->label(),
            'price' => $place->price_level->label(),
            'visit' => $place->visitTimeLabel(),
            'url' => route('places.show', $place),
            'driver_url' => route('driver.show', 'place:'.$place->slug),
        ];
    }

    private function linkCard(string $label, string $url, string $icon): array
    {
        return ['type' => 'link', 'label' => $label, 'url' => $url, 'icon' => $icon];
    }

    /** Three things the assistant can really do, as example questions in the current language. */
    private function defaultSuggestions(): array
    {
        $taksim = Hub::where('slug', 'taksim')->first()?->t('name') ?? 'Taksim';
        $galata = Place::where('slug', 'galata-kulesi')->first()?->t('name') ?? 'Galata';

        return [
            __('Where should I go for :mood?', ['mood' => mb_strtolower(__('plan.moods.history.title'))]),
            __('How do I go from :from to :to?', ['from' => $taksim, 'to' => $galata]),
            __('How do I say thank you?'),
        ];
    }
}
