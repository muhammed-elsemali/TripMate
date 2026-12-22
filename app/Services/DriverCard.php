<?php

namespace App\Services;

use App\Enums\Area;
use App\Models\Hub;
use App\Models\Place;
use App\Support\Turkish;

/**
 * Everything shown on the "Show the driver" card.
 *
 * Two modes:
 *  - 'go'  (taxi, bus, ferry): "Merhaba, Taksim'e gitmek istiyorum." + taxi sentences
 *  - 'ask' (walking, metro):   "Pardon, Taksim nerede?" — taxi sentences are hidden
 *
 * The Turkish text is for the driver. The small translations are for the tourist,
 * in the app language (none when the app is already in Turkish).
 */
final class DriverCard
{
    public const MODES = ['go', 'ask'];

    /** @var list<array{id: string, tr: string, translation: ?string}> */
    public array $sentences = [];

    public string $main;

    public ?string $mainTranslation;

    private function __construct(
        public string $code,            // "place:galata-kulesi" / "hub:taksim"
        public string $nameTr,
        public string $nameLocal,       // in the app language, for the translations
        public ?string $districtTr,
        public float $lat,
        public float $lng,
        public bool $isStop,            // a station / pier / bus stop
        public string $mode,
    ) {
        $this->build();
    }

    public static function fromPlace(Place $place, string $mode = 'go'): self
    {
        return new self('place:'.$place->slug, $place->name_tr, (string) $place->t('name'),
            self::districtTr($place->area?->value), $place->lat, $place->lng, false, self::mode($mode));
    }

    public static function fromHub(Hub $hub, string $mode = 'go'): self
    {
        return new self('hub:'.$hub->slug, $hub->name_tr, $hub->t('name'),
            self::districtTr($hub->district), $hub->lat, $hub->lng, true, self::mode($mode));
    }

    /** "place:slug" / "hub:slug" → a card, or null when unknown. */
    public static function forCode(string $code, string $mode = 'go'): ?self
    {
        if (! preg_match('/^(place|hub):([a-z0-9-]+)$/', $code, $m)) {
            return null;
        }

        return $m[1] === 'place'
            ? (($place = Place::where('slug', $m[2])->first()) ? self::fromPlace($place, $mode) : null)
            : (($hub = Hub::where('slug', $m[2])->first()) ? self::fromHub($hub, $mode) : null);
    }

    public function isAskMode(): bool
    {
        return $this->mode === 'ask';
    }

    /** Free Google Maps link with the real coordinates. */
    public function mapsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.$this->lat.','.$this->lng;
    }

    private function build(): void
    {
        $name = $this->nameTr;
        $local = $this->nameLocal;

        if ($this->isAskMode()) {
            $this->main = Turkish::askSentence($name);
            $this->mainTranslation = $this->translate('Excuse me, where is :name?', $local);
        } else {
            $this->main = Turkish::goSentence($name);
            $this->mainTranslation = Turkish::dative($name) !== null
                ? $this->translate('Hello, I would like to go to :name.', $local)
                : $this->translate('Hello. The place I want to go to: :name', $local);

            foreach ([
                'meter' => ['Lütfen taksimetreyi açar mısınız?', 'Please turn on the meter.'],
                'cost' => ['Yaklaşık ne kadar tutar?', 'About how much will it cost?'],
                'card' => ['Kartla ödeyebilir miyim?', 'Can I pay by card?'],
                'here' => ['Burada inebilir miyim?', 'Can I get off here?'],
            ] as $id => [$tr, $english]) {
                $this->sentences[] = ['id' => $id, 'tr' => $tr, 'translation' => $this->translate($english, $local)];
            }
        }

        // "Is this the stop for …?" — only for stations, piers and bus stops, and only when safe.
        if ($this->isStop && ($question = Turkish::stopQuestion($name)) !== null) {
            $this->sentences[] = ['id' => 'stop', 'tr' => $question, 'translation' => $this->translate('Is this the stop for :name?', $local)];
        }
    }

    /** The tourist's translation, or null when the app is in Turkish (it would repeat the same text). */
    private function translate(string $key, string $name): ?string
    {
        return app()->getLocale() === 'tr' ? null : __($key, ['name' => $name]);
    }

    private static function districtTr(?string $district): ?string
    {
        $area = Area::tryFrom((string) $district);

        return $area ? __("places.areas.{$area->value}", [], 'tr').', İstanbul' : 'İstanbul';
    }

    private static function mode(string $mode): string
    {
        return in_array($mode, self::MODES, true) ? $mode : 'go';
    }
}
